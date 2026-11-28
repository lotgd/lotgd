<?php
declare(strict_types=1);

namespace LotGD2\Game\Handler;

use LotGD2\Attribute\PropertyHandler;
use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Paragraph;
use LotGD2\Event\CharacterChangeEvent;
use LotGD2\Event\FormExtensionEvent;
use LotGD2\Event\StageChangeEvent;
use LotGD2\Game\GameStateService;
use LotGD2\Game\GameTime\NewDay;
use LotGD2\Game\Scene\SceneTemplate\DragonTemplate;
use LotGD2\Game\Scene\SceneTemplate\TrainingTemplate;
use LotGD2\Twig\Component\Admin\GameSettings;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * @phpstan-import-type GameSettingsDataType from GameSettings
 */
#[PropertyHandler]
readonly class HealthHandler
{
    const string HealthPropertyName = 'health';
    const string MaxHealthPropertyName = 'maxHealth';
    const string Resurrections = "resurrections";
    const string Age = "age";
    const string Turns = "turns";

    const string DefaultTurnsGameSetting = "lotgd2_gameSetting_defaultTurns";

    public function __construct(
        private GameStateService $gameStateService,
        private ?LoggerInterface $logger,
    ) {
    }

    public function getHealth(Character $character): int
    {
        return $character->getProperty(static::HealthPropertyName, $character->level * 10);
    }

    public function setHealth(Character $character, int $health): static
    {
        $this->logger?->debug("{$character->id}: health set to {$health} (was {$this->getHealth($character)}) before).");
        $character->setProperty(static::HealthPropertyName, $health);
        return $this;
    }

    /**
     * Increases the health of a Character by a given amount.
     *
     * If the health surpasses the character's max health, the health is limited to the maximum.
     * If the health is going into negative, the character's health is set to 0 instead.
     * @param int|null $health The amount to heal the character. If null is given, character is healed completely.
     * @return $this
     */
    public function heal(Character $character, ?int $health = null): static
    {
        if ($health === null) {
            $health = $this->getMaxHealth($character);
        }

        $this->logger?->debug("{$character->id}: healed by {$health}.");

        $character->setProperty(
            static::HealthPropertyName,
            min(
                $this->getMaxHealth($character),
                max(
                    $this->getHealth($character) + $health,
                    0
                )
            )
        );

        return $this;
    }

    public function getMaxHealth(Character $character): int
    {
        return $character->getProperty(static::MaxHealthPropertyName, $character->level * 10);
    }

    public function setMaxHealth(Character $character, int $maxHealth): static
    {
        $this->logger?->debug("{$character}: Max health set to {$maxHealth} (was {$this->getMaxHealth($character)}) before).");
        $character->setProperty(static::MaxHealthPropertyName, $maxHealth);
        return $this;
    }

    public function addMaxHealth(Character $character, int $maxHealth): static
    {
        $this->setMaxHealth($character, $this->getMaxHealth($character) + $maxHealth);
        return $this;
    }

    public function isAlive(Character $character): bool
    {
        return $this->getHealth($character) > 0;
    }

    public function getResurrections(Character $character): int
    {
        return $character->getProperty(static::Resurrections, 10);
    }

    public function addResurrection(Character $character): self
    {
        $character->setProperty(self::Resurrections, $this->getResurrections($character) + 1);

        $this->logger?->debug("{$character->id}: resurrections incremented to {$this->getTurns($character)}.");
        return $this;
    }

    public function getAge(Character $character): int
    {
        return $character->getProperty(static::Age, 0);
    }

    public function addAge(Character $character): self
    {
        $character->setProperty(self::Age, $this->getAge($character) + 1);

        $this->logger?->debug("{$character->id}: age incremented to {$this->getTurns($character)}.");
        return $this;
    }

    public function getTurns(Character $character): int
    {
        return (int)(
                $character->getProperty(static::Turns)
                ?? $this->gameStateService->getSetting(self::DefaultTurnsGameSetting)
                ?? 30
        );
    }

    public function setTurns(Character $character, ?int $turns = null): self
    {
        $turns = $turns ?? $this->getMaxTurns($character);

        // Prevent turns from getting less than 0
        $turns = max(0, $turns);

        $this->logger?->debug("{$character->id}: turns set to {$turns} (was {$this->getTurns($character)}) before).");

        $character->setProperty(static::Turns, $turns);
        return $this;
    }

    public function addTurns(Character $character, int $turns): self
    {
        $character->setProperty(self::Turns, $this->getTurns($character) + $turns);
        return $this;
    }

    public function decrementTurns(Character $character): self
    {
        $character->setProperty(static::Turns, $this->getTurns($character) - 1);
        return $this;
    }

    public function getMaxTurns(Character $character): int
    {
        return (int)($this->gameStateService->getSetting(self::DefaultTurnsGameSetting)
            ?? 30);
    }

    #[AsEventListener(event: NewDay::OnNewDayAfter)]
    public function onNewDayEvent(StageChangeEvent $event): void
    {
        // Increase Age
        $this->addAge($event->character);

        $event->stage->addParagraph(new Paragraph(
            id: "lotgd.paragraph.Health.newDay.age",
            text: "You open your eyes to discover that a new day has been bestowed upon you. It is day number <l:highlight>{{ age }}</l:highlight>.",
            context: ["age" => $this->getAge($event->character)]
        ));

        // Reset turns
        $this->setTurns(character: $event->character);

        $event->stage->addParagraph(new AlertParagraph(
            id: "lotgd.paragraph.Health.newDay.turns",
            text: "Today, you have <l:highlight>{{ turns }} turns</l:highlight> available.",
            context: ["turns" => $this->getTurns($event->character)]
        ));

        // Add a resurrection notice if the user was not alive prior to today
        if ($this->isAlive($event->character) === false) {
            $this->addResurrection($event->character);

            $event->stage->addParagraph(new AlertParagraph(
                id: "lotgd.paragraph.Health.newDay.resurrection",
                text: "You are resurrected! This is resurrection number <l:highlight>{{ resurrections }}</l:highlight>",
                context: ["resurrections" => $this->getResurrections($event->character)],
                color: "light-yellow",
            ));
        }

        // Restore health completely
        $this->heal(character: $event->character);

        $event->stage->addParagraph(new AlertParagraph(
            id: "lotgd.paragraph.Health.newDay.heal",
            text: "Your health was restored to {{ maxHealth }}.",
            context: ["maxHealth" => $this->getMaxHealth($event->character)],
            color: "dark-green",
        ));
    }

    #[AsEventListener(event: TrainingTemplate::OnCharacterLevelUp, priority: -100)]
    public function onCharacterLevelIncrease(CharacterChangeEvent $event): void
    {
        $deltaLevel = $event->character->level - $event->characterBefore->level;

        if ($deltaLevel > 0) {
            // If the character has not a health property set yet; adding 10 points will add these 10 points _twice_.
            //  Once indirectly, as getMaxHealth automatically scales with the characters level and will already have
            //   accounted for the level change.
            //  Once directly, by addMaxHealth.
            // Example: If the character turns 2, addMaxHealth will call getMaxHealth which will already return 20 max health.
            // We fix this now by setting the max health property to the level of the old character
            if ($event->character->getProperty(self::MaxHealthPropertyName) === null) {
                $this->setMaxHealth($event->character, $this->getMaxHealth($event->characterBefore));
            }

            $this->logger?->debug("{$event->character}: HealthHandler: OnCharacterLevelIncrease: DeltaLevel is $deltaLevel.");
            $this->addMaxHealth($event->character, $deltaLevel * 10);
            $this->heal($event->character, null);

            $event->stage->addParagraph(new AlertParagraph(
                id: "lotgd2.paragraph.healthHandler.levelUpAlert",
                text: "Your <l:highlight>maximum health</l:highlight> is now <l:highlight>{{ maxHealth }}</l:highlight>.",
                context: [
                    "maxHealth" => $this->getMaxHealth($event->character),
                ],
                color: "light-green",
            ));
        }
    }

    #[AsEventListener(event: DragonTemplate::OnCharacterReset)]
    public function onCharacterReset(CharacterChangeEvent $event): void
    {
        $deltaLevel = $event->characterBefore->level - $event->character->level;

        if ($deltaLevel > 0) {
            $deltaHealth = $deltaLevel * 10;
            $this->addMaxHealth($event->character, -$deltaHealth);
            $this->heal($event->character, -$deltaHealth);
        }
    }

    /**
     * @param FormExtensionEvent<GameSettingsDataType> $event
     * @return void
     */
    #[AsEventListener(event: GameSettings::FormExtensionEventName)]
    public function onGameSettingsFormExtension(FormExtensionEvent $event): void
    {
        $event->add(
            self::DefaultTurnsGameSetting, IntegerType::class, [
                "label" => "Default Number of Turns",
                "help" => "Number of turns a normal character should have per game day."
                    . " On top of that, extra points can get added depending on modules and other settings.",
                "constraints" => [
                    new Range(min: 1),
                    new NotBlank(),
                ],
                "data" => 30,
            ]
        );
    }
}
