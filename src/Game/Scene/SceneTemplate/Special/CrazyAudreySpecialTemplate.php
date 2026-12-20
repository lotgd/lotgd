<?php
declare(strict_types=1);

namespace LotGD2\Game\Scene\SceneTemplate\Special;

use LotGD2\Attribute\TemplateType;
use LotGD2\Entity\Action;
use LotGD2\Entity\ActionGroup;
use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Entity\Mapped\Stage;
use LotGD2\Entity\Paragraph;
use LotGD2\Form\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplateType;
use LotGD2\Game\Error\GameError;
use LotGD2\Game\Handler\HandlerRegistry;
use LotGD2\Game\Handler\WealthHandler;
use LotGD2\Game\Random\DiceBagInterface;
use LotGD2\Game\RewardService;
use LotGD2\Game\Scene\SceneTemplate\SpecialTemplate;
use LotGD2\Game\Scene\SpecialService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

/**
 * @phpstan-type CrazyAudreySpecialConfiguration array{
 *     winChance: Possibilities,
 *     colors: string,
 *     costs: int,
 *     jackpot: bool,
 *     jackpotFactor: float,
 *     rewards: array{
 *          jackpot: Reward,
 *          majorWin: Reward,
 *          minorWin: Reward,
 *          lost: Reward,
 *     },
 *     texts: array{
 *         run: string,
 *         notEnoughGold: string,
 *         jackpot: string,
 *         majorWin: string,
 *         minorWin: string,
 *         lost: string,
 *     },
 * }
 * @extends SpecialTemplate<CrazyAudreySpecialConfiguration>
 */
#[Autoconfigure(public: true)]
#[TemplateType(CrazyAudreySpecialTemplateType::class)]
class CrazyAudreySpecialTemplate extends SpecialTemplate
{
    const string ActionPlay = "LotGD_Action_CrazyAudreySpecial_Play";
    const string ActionRun = "LotGD_Action_CrazyAudreySpecial_Run";

    const ParagraphRun = "LotGD_Paragraph_CrazyAudreySpecial_Run";
    const ParagraphNotEnoughGold = "LotGD_Paragraph_CrazyAudreySpecial_NotEnoughGold";
    const ParagraphPlay = "LotGD_Paragraph_CrazyAudreySpecial_Play";
    const ParagraphError = "LotGD_Paragraph_CrazyAudreySpecial_Error";
    const ParagraphJackpotAlert = "LotGD_Paragraph_CrazyAudreySpecial_JackpotAlert";
    const SceneJackpotProperty = "LotGD_Scene_CrazyAudreySpecial_Jackpot";

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly DiceBagInterface $diceBag,
        private readonly SpecialService $specialService,
        private readonly HandlerRegistry $handlerRegistry,
        private readonly RewardService $rewardService,
    ) {
    }

    public function onSceneChange(): void
    {
        $op = $this->action->getParameter("op");

        match ($op) {
            default => $this->introAction(),
            "run" => $this->runAction("run"),
            "play" => $this->playAction(),
        };
    }

    public function introAction(): void
    {
        $config = $this->getConfig();
        $wealthHandler = $this->handlerRegistry->get(WealthHandler::class);

        $this->stage->addAction(ActionGroup::EMPTY, new Action(
            $this->scene,
            title: "Play",
            parameters: [
                "op" => "play",
            ],
            reference: self::ActionPlay,
        ));

        $this->stage->addAction(ActionGroup::EMPTY, new Action(
            $this->scene,
            title: "Run",
            parameters: [
                "op" => "run",
            ],
            reference: self::ActionRun,
        ));

        $this->stage->paragraphs[Stage::SceneText]?->addContext("costs", $config["costs"]);
        $this->stage->paragraphs[Stage::SceneText]?->addContext("jackpot", $wealthHandler->getGold($this->scene));
    }

    /**
     * Action of the player chooses to run away from the event.
     * @param "run"|"notEnoughGold" $textId
     * @return void
     * @throws GameError
     */
    public function runAction(string $textId): void
    {
        $this->specialService->restoreOriginalActions($this->stage);
        $config = $this->getConfig();

        $this->stage->paragraphs = [
            new Paragraph(
                id: self::ParagraphRun,
                text: $config["texts"][$textId] ?? "There is no text.",
            )
        ];
    }

    /**
     * @return void
     * @throws GameError
     */
    public function playAction(): void
    {
        $this->specialService->restoreOriginalActions($this->stage);
        $config = $this->getConfig();
        $character = $this->character;
        $scene = $this->scene;
        $wealthHandler = $this->handlerRegistry->get(WealthHandler::class);
        $allColors = explode(",", $config["colors"] ?? "");
        if (count($allColors) < 3) {
            $allColors = ["black", "white", "orange"];
        }

        if ($config["costs"]) {
            if ($wealthHandler->getGold($character) < $config["costs"]) {
                // The character has not enough gold
                $this->runAction("notEnoughGold");
                return;
            } else {
                // The character has enough gold, we move the costs.
                $wealthHandler->addGold($character, -$config["costs"]);
                $wealthHandler->addGold($scene, (int)floor($config["costs"] * $config["jackpotFactor"]));
            }
        }

        $context = ["costs" => $config["costs"], "jackpot" => $wealthHandler->getGold($scene)];

        $chanceResult = $this->diceBag->evaluatePossibilities($config["winChance"]);

        if (count($chanceResult) !== 4) {
            $this->specialService->errorReturn($this->stage, "Win chance returned an unexpected number of chance results", ["chance" => $chanceResult]);
            return;
        }

        $paragraphs = [];

        if ($chanceResult[0] === True) {
            $rolledColors = $this->diceBag->pick($allColors);
            $context["colors"] = [$rolledColors[0], $rolledColors[0], $rolledColors[0]];
            $jackpot = $wealthHandler->getGold($scene);
            $field = "jackpot";

            if ($config["jackpot"] and $jackpot > 0) {
                // Jackpot can be 0 if either jackpot was turned on while costs are 0, or the jackpotFactor is close to 0.
                $this->logger->debug("{$scene}: Character won the Jackpot: {$jackpot}");
                $wealthHandler->addGold($character, $jackpot);
                $wealthHandler->setGold($scene, 0);

                $paragraphs[] = new AlertParagraph(
                    id: self::ParagraphJackpotAlert,
                    text: "You receive <l:highlight>{{ value }}</l:highlight> gold!",
                    context: [
                        "value" => $jackpot,
                    ],
                );
            }
        } elseif ($chanceResult[1] === True) {
            $rolledColors = $this->diceBag->pick($allColors);
            $context["colors"] = [$rolledColors[0], $rolledColors[0], $rolledColors[0]];
            $field = "majorWin";
        } elseif ($chanceResult[2] === True) {
            $rolledColors = $this->diceBag->pick($allColors, 2);
            $context["colors"] = [$rolledColors[0], $rolledColors[0], $rolledColors[1]];
            $field = "minorWin";
        } else {
            $rolledColors = $this->diceBag->pick($allColors, 3);
            $context["colors"] = [$rolledColors[0], $rolledColors[1], $rolledColors[2]];
            $field = "lost";
        }

        $alert = $this->rewardService->claim($character, $config["rewards"][$field] ?? new Reward());
        if ($alert) {
            $paragraphs[] = $alert;
        }

        $this->stage->paragraphs = [
            new Paragraph(
                id: self::ParagraphPlay,
                text: $config["texts"][$field] ?? "There is no text.",
                context: $context,
            ),
            ... $paragraphs,
        ];
    }

    /**
     * @return CrazyAudreySpecialConfiguration
     */
    public function getConfig(): array
    {
        $default = new CrazyAudreySpecialTemplateType()
            ->getDefaultData();

        /** @var CrazyAudreySpecialConfiguration $config */
        $config = array_replace_recursive($default, $this->scene->templateConfig);

        return $config;
    }
}