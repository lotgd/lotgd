<?php
declare(strict_types=1);

namespace LotGD2\Game\Handler;

use LotGD2\Attribute\PropertyHandler;
use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Character\LootPosition;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Paragraph;
use LotGD2\Event\CharacterChangeEvent;
use LotGD2\Event\FormExtensionEvent;
use LotGD2\Event\LootBagEvent;
use LotGD2\Event\NewEntityEvent;
use LotGD2\Event\OptionExtensionEvent;
use LotGD2\Event\RewardEvent;
use LotGD2\Form\GroupedFormType;
use LotGD2\Game\Character\CharacterService;
use LotGD2\Game\Error\GameError;
use LotGD2\Game\GameStateService;
use LotGD2\Game\RewardService;
use LotGD2\Game\Scene\SceneTemplate\DragonTemplate;
use LotGD2\Game\Scene\SceneTemplate\FightTemplate;
use LotGD2\Twig\Component\Admin\GameSettings;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Handles standard wealth related actions, such as adding, removing, setting or getting gold and gems.
 *
 * Accepts any PropertyInterface.
 *
 * Additionally, adds event handlers for gold and gem related events.
 * @phpstan-import-type GameSettingsDataType from GameSettings
 */
#[PropertyHandler]
readonly class WealthHandler
{
    const string GoldPropertyName = 'gold';
    const string GemPropertyName = 'gems';
    const string GoldLoot = "lotgd2_loot_Gold";
    const string GoldLootClaimParagraph = "lotgd2_paragraph_Gold_LootBagClaim";
    const string GemLoot = "lotgd2_loot_Gem";
    const string GemLootClaimParagraph = "lotgd2_paragraph_Gem_LootBagClaim";

    const string DefaultGoldGameSetting = "lotgd2_gameSetting_defaultGold";
    const string MaxStartGoldGameSetting = "lotgd2_gameSetting_maxGold";
    const string StartGoldScalesWithDragonKillGameSetting = "lotgd2_gameSetting_defaultGoldDkScaling";

    const string GemReward = "lotgd2_reward_Gem";
    const string GoldReward = "lotgd2_reward_Gold";

    public function __construct(
        private GameStateService $gameStateService,
        private ?LoggerInterface $logger,
    ) {
    }

    public function getGold(PropertyInterface $entity): int
    {
        return $entity->getProperty(self::GoldPropertyName, null) ?? 50;
    }

    public function setGold(PropertyInterface $entity, int $gold): static
    {
        $this->logger?->debug("{$entity} set new gold amount ($gold). Was {$this->getGold($entity)}.");

        $entity->setProperty(self::GoldPropertyName, $gold);
        return $this;
    }

    public function addGold(PropertyInterface $entity, int $gold): static
    {
        $newGoldAmount = $this->getGold($entity) + $gold;
        $this->logger?->debug("{$entity} add gold ($gold). Was {$this->getGold($entity)}, is now {$newGoldAmount}");

        $entity->setProperty(self::GoldPropertyName, $newGoldAmount);
        return $this;
    }

    public function removeGold(PropertyInterface $entity, int $gold): static
    {
        return $this->addGold($entity, -$gold);
    }

    public function getGems(PropertyInterface $entity): int
    {
        return $entity->getProperty(self::GemPropertyName, 0);
    }

    public function setGems(PropertyInterface $entity, int $gems): static
    {
        $this->logger?->debug("{$entity} set new gem amount to $gems. Was {$this->getGems($entity)}.");

        $entity->setProperty(self::GemPropertyName, $gems);
        return $this;
    }

    public function addGems(PropertyInterface $entity, int $gems = 1): static
    {
        $newGemAmount = (int)($entity->getProperty(self::GemPropertyName, 0) + $gems);
        $this->logger?->debug("{$entity} add gems ($gems). Was {$this->getGems($entity)}, is now {$newGemAmount}");

        $entity->setProperty(self::GemPropertyName, $newGemAmount);
        return $this;
    }

    #[AsEventListener(FightTemplate::OnLootBagFill)]
    public function onLootBagFill(LootBagEvent $event): void
    {
        $event->lootBag->add(new LootPosition(self::GoldLoot, [
            "minValue" => 0,
            "maxValue" => $event->battleState->badGuy->kwargs["gold"] ?? 1,
        ]));
    }

    #[AsEventListener(FightTemplate::OnLootBagClaim)]
    public function onLootBagClaim(LootBagEvent $event): void
    {
        $lootBag = $event->lootBag;
        $position = $lootBag->get(self::GoldLoot);

        if ($position === null) {
            $this->logger->debug("Impossible to claim gold loot: No gold loot exists.");
            return;
        }

        if (!isset($position->loot["minValue"])) {
            $this->logger->debug("There is no minValue on GoldLoot position. It was probably removed accidentally.");
        }

        if (!isset($position->loot["maxValue"])) {
            $this->logger->debug("There is no minValue on GoldLoot position. It was probably removed accidentally.");
        }

        $goldReward = $lootBag->diceBag->pseudoBell($position->loot["minValue"] ?? 0, $position->loot["maxValue"] ?? 0);

        if ($goldReward > 0) {
            $this->addGold($event->character, $goldReward);

            $event->stage?->addParagraph(new AlertParagraph(
                self::GoldLootClaimParagraph,
                text: <<<HTML
                    You earn <l:highlight>{{ gold }} gold<</l:highlight>.
                    HTML,
                context: [
                    "gold" => $goldReward,
                ],
                color: "light-yellow",
            ));
        } else {
            $this->logger->debug("GoldLoot's reward was calculated to 0");
        }
    }

    /**
     * @param FormExtensionEvent<GameSettingsDataType> $event
     * @return void
     */
    #[AsEventListener(event: GameSettings::FormExtensionEventName)]
    public function onGameSettingsFormExtension(FormExtensionEvent $event): void
    {
        $builder = $event->builder;

        $builder->add(
            $builder->create(
                "gold",
                GroupedFormType::class,
                options: [
                    "inherit_data" => true,
                ],
            )
            ->add(
                self::DefaultGoldGameSetting, IntegerType::class, [
                    "label" => "Default Gold a new character should own",
                    "help" => <<<TXT
                Whenever a character is created or reset after a dragon kill, this amount of gold
                is given to him.
                TXT,
                    "constraints" => [
                        new Range(min: 0),
                        new NotBlank(),
                    ],
                    "data" => 50,
                ]
            )
            ->add(
                self::StartGoldScalesWithDragonKillGameSetting, CheckboxType::class, [
                    "required" => false,
                    "label" => "Default Gold scales with the number of dragons killed",
                    "help" => <<<TXT
                Turn this on to scale the start gold of a character after he kills a dragon (dk*startGold)
                TXT,
                    "data" => true,
                ]
            )
            ->add(
                self::MaxStartGoldGameSetting, IntegerType::class, [
                    "label" => "Maximum gold a character receives after a dragon kill",
                    "help" => <<<TXT
                Whenever a character kills a dragon, the amount the character carries gets reset and the
                character receives dk*startGold (if activated above). With this setting, you can add a 
                limit on it.
                TXT,
                    "constraints" => [
                        new Range(min: -1),
                        new NotBlank(),
                    ],
                    "data" => 300,
                ]
            )
        );
    }

    #[AsEventListener(DragonTemplate::OnCharacterReset)]
    public function onCharacterReset(CharacterChangeEvent $event): void
    {
        $startGoldScales = (bool)($this->gameStateService->getSetting(self::StartGoldScalesWithDragonKillGameSetting) ?? true);
        $startGold = (int)($this->gameStateService->getSetting(self::DefaultGoldGameSetting) ?? 50);
        $maxStartGold = (int)($this->gameStateService->getSetting(self::MaxStartGoldGameSetting) ?? 300);
        $dragonKill = (int)($event->parameters[DragonTemplate::OnCharacterResetDragonCounterParameter] ?? 0);

        if ($startGoldScales) {
            $gold = min($maxStartGold, $dragonKill * $startGold);
        } else {
            $gold = $startGold;
        }

        $this->logger->debug("Set default gold after character reset.");
        $this->setGold($event->character, $gold);
    }

    /**
     * @param NewEntityEvent<Character> $event
     * @return void
     * @throws GameError
     */
    #[AsEventListener(CharacterService::NewCharacterEventName)]
    public function onCharacterCreation(NewEntityEvent $event): void
    {
        $character = $event->entity;
        if (!($character instanceof Character)) {
            return;
        }

        $startGold = (int)($this->gameStateService->getSetting(self::DefaultGoldGameSetting) ?? 50);

        $this->logger->debug("Set default gold after character was created.");
        $this->setGold($character, $startGold);
    }

    #[AsEventListener(event: RewardService::FormExtensionEvent)]
    public function onRewardTypeOptionExtension(OptionExtensionEvent $event): void
    {
        $event->add(self::GoldReward, "Gold");
        $event->add(self::GemReward, "Gems");
    }

    /**
     * @param RewardEvent $event
     * @return void
     */
    #[AsEventListener(event: RewardService::ClaimEvent)]
    public function onRewardClaim(RewardEvent $event): void
    {
        if ($event->reward->name === self::GoldReward) {
            $this->addGold($event->entity, $event->reward->amount);
            $event->setAlert(new AlertParagraph(
                id: self::GoldReward,
                text: "You {% if amount > 0 %} got {% else %} lost {% endif %} "
                ."<l:highlight>{{ amount }} gold</l:highlight>.",
                context: [
                    "amount" => $event->reward->amount,
                ],
                color: $event->reward->amount > 0 ?"light-cyan" : "light-red",
            ));
            $event->stopPropagation();
        } elseif ($event->reward->name === self::GemReward) {
            $this->addGems($event->entity, $event->reward->amount);
            $event->setAlert(new AlertParagraph(
                id: self::GemReward,
                text: "You {% if amount > 0 %} got {% else %} lost {% endif %} "
                ."<l:highlight>{{ amount }}  {% if amount|abs > 1 %}gems{% else %}gem{% endif %}</l:highlight>.",
                context: [
                    "amount" => $event->reward->amount,
                ],
                color: $event->reward->amount > 0 ?"light-cyan" : "light-red",
            ));
            $event->stopPropagation();
        }
    }
}
