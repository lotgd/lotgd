<?php
declare(strict_types=1);

namespace LotGD2\Game\Scene\SceneTemplate;

use LotGD2\Attribute\TemplateType;
use LotGD2\Entity\Action;
use LotGD2\Entity\ActionGroup;
use LotGD2\Entity\DataObject\Chance;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\Stage;
use LotGD2\Entity\Paragraph;
use LotGD2\Form\Scene\SceneTemplate\FightTemplateType;
use LotGD2\Game\Battle\Battle;
use LotGD2\Game\Error\SpecialNotFoundError;
use LotGD2\Game\GameStateService;
use LotGD2\Game\Handler\HandlerRegistry;
use LotGD2\Game\Handler\WealthHandler;
use LotGD2\Game\Handler\HealthHandler;
use LotGD2\Game\Handler\StatsHandler;
use LotGD2\Game\Random\DiceBagInterface;
use LotGD2\Game\Scene\SceneAttachment\BattleAttachment;
use LotGD2\Game\Scene\SpecialService;
use LotGD2\Repository\AttachmentRepository;
use LotGD2\Repository\CreatureRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @phpstan-type FightTemplateConfiguration array{
 *     searchFightAction: string,
 *     searchSlummingAction: string,
 *     searchThrillseekingAction: string,
 *     specialChance: Chance,
 * }
 * @implements SceneTemplateInterface<FightTemplateConfiguration>
 */
#[Autoconfigure(public: true)]
#[TemplateType(FightTemplateType::class)]
class FightTemplate implements SceneTemplateInterface
{
    use DefaultSceneTemplate;
    use DefaultFightTrait;

    const string ActionGroupSearch = "lotgd2.actionGroup.fightTemplate.search";

    public function __construct(
        private readonly Security                 $security,
        private readonly LoggerInterface          $logger,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly AttachmentRepository     $attachmentRepository,
        private readonly DiceBagInterface         $diceBag,
        private readonly CreatureRepository       $creatureRepository,
        private readonly Battle                   $battle,
        private readonly HandlerRegistry          $handlerRegistry,
        private readonly SpecialService           $specialService,
        private readonly GameStateService         $gameStateService,
    ) {
    }

    public function onSceneChange(): void
    {
        $op = $this->action->getParameter("op");
        $this->logger->debug("Called FightTemplate::onSceneChange, op={$op}");

        if ($op === "cheat" and $this->security->isGranted("ROLE_CHEATS_ENABLED")) {
            $this->handleCheats($this->action->getParameter("what"));
        }

        match($op) {
            "search" => $this->searchAction(),
            default => $this->defaultAction(),
        };
    }

    public function getStage(): Stage
    {
        return $this->stage;
    }

    public function getScene(): Scene
    {
        return $this->scene;
    }

    /**
     * Offers the default scene but adds navigation to pick battles.
     * @return void
     */
    public function defaultAction(): void
    {
        $this->logger->debug("Called FightTemplate::defaultAction");

        if ($this->handlerRegistry->get(HealthHandler::class)->isAlive($this->character) === false) {
            $this->stage->addParagraph(new Paragraph(
                id: "lotgd2.paragraph.fightTemplate.isDeadMessage",
                text: "You are dead. You can't fight any more battles today.",
            ));
        }

        $this->addDefaultActions($this->stage ,$this->scene, $this->character);
    }

    /**
     * Searches for a
     * @return void
     */
    public function searchAction(): void
    {
        if ($this->handlerRegistry->get(HealthHandler::class)->getTurns($this->character) <= 0) {
            $this->defaultAction();
            $this->stage->paragraphs = [
                new Paragraph(
                    id: "lotgd2.paragraph.fightTemplate.tooTired",
                    text: "You are too tired to search the forest any longer today. Perhaps tomorrow you will have more energy.",
                )
            ];

            return;
        }

        $specialChance = $this->scene->templateConfig["specialChance"] ?? 0.14;

        // Handle specials
        if ($this->diceBag->chance($specialChance)) {
            $this->logger->debug("FightTemplate::searchAction, special event triggered.");
            try {
                $this->specialService->runSpecial($this->stage);

                // Stop execution if exception was not thrown.
                return;
            } catch (SpecialNotFoundError $e) {
                $this->logger->debug("FightTemplate::searchAction, no special found.");
            }

            // Continue as normal if exception was caught; in this case, there are no specials available and we pretend
            //  everything is working as expected.
        }

        // Adjust level
        $level = intval($this->action->getParameter("level", 0));
        $this->logger->debug("Called FightTemplate::searchAction, with level={$level}");
        $level += $this->getRandomLevelChange();
        $level = max(1, $this->handlerRegistry->get(StatsHandler::class)->getLevel($this->character) + $level); // Make sure the level is at least 1
        $this->logger->debug("FightTemplate::searchAction, level adjusted to {$level}");

        // Find creature
        $creature = $this->creatureRepository->getRandomCreature($level);

        if (!$creature) {
            $this->addDefaultActions($this->stage, $this->scene, $this->character);
            $this->stage->paragraphs = [
                new Paragraph(
                    id: "lotgd2.paragraph.fightTemplate.tooPeaceful",
                    text: "This place looks very peaceful.",
                )
            ];
            $this->logger->critical("Character {$this->character->id} did not find any creatures");
            return;
        }

        $this->logger->debug("Found a creature to battle. {$creature->name}, level: {$creature->level}, health: {$creature->health}");

        // Find attachment
        $attachment = $this->attachmentRepository->findOneByAttachmentClass(BattleAttachment::class);

        if ($attachment) {
            $this->handlerRegistry->get(HealthHandler::class)->decrementTurns($this->character);
            $battleState = $this->battle->start($this->character, $creature, $this->gameStateService);

            $this->stage->addAttachment($attachment, data: [
                "battleState" => $battleState,
            ]);

            $params = ["op" => "fight"];

            if ($this->diceBag->chance(0.25)) {
                // Player is getting surprised
                $this->stage->paragraphs = [
                    new Paragraph(
                        id: "lotgd2.paragraph.fightTemplate.fightCharacterIsSurprised",
                        text: <<<HTML
                            You walk through the forest, looking for a monster to fight against. Suddenly, 
                            a <l:highlight>{{ badGuy.name }}</l:highlight> appears, ready to fight you with its weapon <l:highlight>{{ badGuy.weapon }}</l:highlight>.    
                            HTML,
                        context: [
                            "badGuy" => $battleState->badGuy,
                        ]
                    )
                ];
            } else {
                // Player is getting surprised
                $this->stage->paragraphs = [
                    new Paragraph(
                        id: "lotgd2.paragraph.fightTemplate.fightCreatureIsSurprised",
                        text: <<<HTML
                            You walk through the forest, looking for a monster to fight against. After a while, you encounter 
                            a <l:highlight>{{ badGuy.name }}</l:highlight> wielding its weapon <l:highlight>{{ badGuy.weapon }}</l:highlight>.
                            
                            It has not yet spotted you, allowing you a surprise attack  
                            HTML,
                        context: [
                            "badGuy" => $battleState->badGuy,
                        ]
                    )
                ];

                $params["surprise"] = true;
            }

            $this->stage->clearActionGroups();
            $this->battle->addFightActions($this->stage, $this->scene, $battleState, $this->character, $params);
        } else {
            $this->stage->paragraphs = [
                new Paragraph(
                    id: "lotgd2.paragraph.fightTemplate.noMonstersFound",
                    text: "You are too blind to see any monsters. Maybe pray to the gods and ask for why that is?",
                )
            ];

            $this->logger->critical("Cannot attach attachment " . BattleAttachment::class . ": Not installed.");

            $this->addDefaultActions($this->stage, $this->scene, $this->character);
        }
    }

    /**
     * Adds the actions required to search for a fight. The level action parameter defines the difficulty.
     * @param Stage $stage
     * @param Scene $scene
     * @param Character $character
     * @return void
     */
    public function addDefaultActions(
        Stage $stage,
        Scene $scene,
        Character $character,
    ): void {
        if ($this->handlerRegistry->get(HealthHandler::class)->isAlive($character)) {
            $actionGroup = new ActionGroup(self::ActionGroupSearch, $scene->title);

            $actionGroup->addAction(
                new Action(
                    scene: $scene,
                    title: $scene->templateConfig["searchFightAction"],
                    parameters: [
                        "op" => "search",
                        "level" => 0,
                    ]
                )
            );

            // Only allow searching for easy battles if the level is larger than 1.
            //  Enemies can only be level 1 or higher, so it wouldn't make sense
            //  to offer this option on level 1.
            if ($stage->owner->level > 1) {
                $actionGroup->addAction(
                    new Action(
                        scene: $scene,
                        title: $scene->templateConfig["searchSlummingAction"] ?? "Go slumming",
                        parameters: [
                            "op" => "search",
                            "level" => -1,
                        ]
                    )
                );
            }

            $actionGroup->addAction(
                new Action(
                    scene: $scene,
                    title: $scene->templateConfig["searchThrillseekingAction"] ?? "Go thrillseeking",
                    parameters: [
                        "op" => "search",
                        "level" => 1,
                    ]
                )
            );

            $stage->addActionGroup($actionGroup);
        }

        if ($this->security->isGranted("ROLE_CHEATS_ENABLED")) {
            $cheatsGroup = new ActionGroup("lotgd2.actionGroup.fightTemplate.cheats", "Cheats");
            $cheatsGroup->setActions([
                new Action(
                    scene: $scene,
                    title: "#! Gain 1000 experience",
                    parameters: ["op" => "cheat", "what" => "experience"],
                    reference: "lotgd2.action.fightTemplate.cheats.experience",
                ),
                new Action(
                    scene: $scene,
                    title: "#! Gain 1000 gold",
                    parameters: ["op" => "cheat", "what" => "gold"],
                    reference: "lotgd2.action.fightTemplate.cheats.gold",)
            ]);

            $stage->addActionGroup($cheatsGroup);
        }
    }

    /**
     * Returns a level modifier to get easier or more difficult battles
     * @return int<-1, 1>
     */
    public function getRandomLevelChange(): int
    {
        $level = 0;
        // The original code only modifies the level if e_rand(0,2)==1
        // With e_rand(), the two extremes are roughly half as likely as the others.
        // That would put e_rand(0, 2) as the same as a 50% chance.

        // Then, a level increment is done if e_rand(1,5)==1
        //  This is a 25% chance for 2, 3 and 4, and 12.5% for 1 and 5, making this effectively a 12.5% chance
        $level += $this->diceBag->chance(0.125, 4) ? 1 : 0;

        // At the same time, a negative level increment is done if e_rand(1,3)==1
        // This is a 50% chance for 2, and a 25% chance for 1 and 3, making this effectively a 25% chance
        $level -= $this->diceBag->chance(0.25, 4) ? 1 : 0;

        // There are 3 outcomes here:
        //  -  5.47% chance for a positive increase (P(plev) * (1-P(nlev))
        //  - 11.71% chance for a negative increase ((1-P(plev) * P(nlev))
        //  - 82.81% chance for no change (1 - P(plev) * (1-P(nlev) - (1-P(plev) * P(nlev))
        return $level;
    }

    public function handleCheats(string $cheat): void
    {
        if ($cheat === "experience") {
            $this->handlerRegistry->get(StatsHandler::class)->addExperience($this->character, 1000);
        } elseif ($cheat === "gold") {
            $this->handlerRegistry->get(WealthHandler::class)->addGold($this->character, 1000);
        }
    }
}