<?php
declare(strict_types=1);

namespace LotGD2\Tests\Game\Race;

use LotGD2\Entity\Action;
use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Battle\BattleState;
use LotGD2\Entity\Battle\FighterInterface;
use LotGD2\Entity\Character\LootBag;
use LotGD2\Entity\Character\LootPosition;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Race;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\Stage;
use LotGD2\Entity\Paragraph;
use LotGD2\Event\LootBagEvent;
use LotGD2\Event\StageChangeEvent;
use LotGD2\Game\Handler\HealthHandler;
use LotGD2\Game\Handler\RaceHandler;
use LotGD2\Game\Handler\StatsHandler;
use LotGD2\Game\Handler\WealthHandler;
use LotGD2\Game\Race\StandardRace;
use LotGD2\Game\Random\DiceBag;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(StandardRace::class)]
#[UsesClass(Action::class)]
#[UsesClass(AlertParagraph::class)]
#[UsesClass(BattleState::class)]
#[UsesClass(Character::class)]
#[UsesClass(DiceBag::class)]
#[UsesClass(LootBag::class)]
#[UsesClass(LootBagEvent::class)]
#[UsesClass(LootPosition::class)]
#[UsesClass(Paragraph::class)]
#[UsesClass(Race::class)]
#[UsesClass(Scene::class)]
#[UsesClass(Stage::class)]
#[UsesClass(StageChangeEvent::class)]
final class StandardRaceTest extends TestCase
{
    private function createStandardRace(
        ?LoggerInterface $logger = null,
        ?StatsHandler $stats = null,
        ?HealthHandler $health = null,
        ?RaceHandler $race = null,
    ): StandardRace {
        return new StandardRace(
            $logger ?? $this->createStub(LoggerInterface::class),
            $stats ?? $this->createStub(StatsHandler::class),
            $health ?? $this->createStub(HealthHandler::class),
            $race ?? $this->createStub(RaceHandler::class),
        );
    }

    private function createLootEvent(Character $character, LootBag $bag): LootBagEvent
    {
        $battle = new BattleState($this->createStub(FighterInterface::class), $this->createStub(FighterInterface::class));
        $battle->setCharacter($character);
        return new LootBagEvent($battle, $bag);
    }

    #[TestWith([[], false])]
    #[TestWith([["attack" => 0, "defense" => 0, "health" => 0], false])]
    #[TestWith([["attack" => 2, "defense" => -3, "health" => 4], true])]
    public function testSelectAndDeselect(array $configuration, bool $changed): void
    {
        $character = new Character();
        $race = new Race(name: "Elf", configuration: $configuration);
        $stats = $this->createMock(StatsHandler::class);
        $health = $this->createMock(HealthHandler::class);

        if ($changed) {
            $attackCalls = $defenseCalls = $healthCalls = 0;

            $stats->expects($this->exactly(2))->method("addAttack")
                ->willReturnCallback(function (Character $actual, int $value) use ($character, $stats, &$attackCalls, $configuration): StatsHandler {
                    $this->assertSame($character, $actual);

                    if ($attackCalls === 0) {
                        $this->assertSame($configuration["attack"], $value);
                    } else {
                        $this->assertSame(-$configuration["attack"], $value);
                    }

                    $attackCalls++;

                    return $stats;
                });

            $stats->expects($this->exactly(2))->method("addDefense")
                ->willReturnCallback(function (Character $actual, int $value) use ($character, $stats, &$defenseCalls, $configuration): StatsHandler {
                    $this->assertSame($character, $actual);

                    if ($defenseCalls === 0) {
                        $this->assertSame($configuration["defense"], $value);
                    } else {
                        $this->assertSame(-$configuration["defense"], $value);
                    }

                    $defenseCalls++;

                    return $stats;
                });

            $health->expects($this->exactly(2))->method("addMaxHealth")
                ->willReturnCallback(function (Character $actual, int $value) use ($character, $health, &$healthCalls, $configuration): HealthHandler {
                    $this->assertSame($character, $actual);

                    if ($healthCalls === 0) {
                        $this->assertSame($configuration["health"], $value);
                    } else {
                        $this->assertSame(-$configuration["health"], $value);
                    }

                    $healthCalls++;

                    return $health;
                });
        } else {
            $stats->expects($this->never())->method("addAttack");
            $stats->expects($this->never())->method("addDefense");
            $health->expects($this->never())->method("addMaxHealth");
        }

        $standard = $this->createStandardRace(stats: $stats, health: $health);
        $standard->onSelect($character, $race);
        $race->configuration = [];
        $standard->onDeselect($character, $race, $configuration);
    }

    #[TestWith([false, null, null, null])]
    #[TestWith([true, "another race", null, null])]
    #[TestWith([true, StandardRace::class, null, null])]
    #[TestWith([true, StandardRace::class, [], 0])]
    #[TestWith([true, StandardRace::class, ["turns" => 0], 0])]
    #[TestWith([true, StandardRace::class, ["turns" => 3], 3])]
    #[TestWith([true, StandardRace::class, ["turns" => -2], -2])]
    public function testNewDay(bool $hasRace, ?string $raceClass, ?array $configuration, ?int $turns): void
    {
        $character = new Character();
        $stage = new Stage(owner: $character);
        $event = new StageChangeEvent($stage, new Action(), new Scene());

        $raceHandler = $this->createStub(RaceHandler::class);
        $raceHandler->method("hasRace")->willReturn($hasRace);
        $raceHandler->method("getRaceClass")->willReturn($raceClass);
        $raceHandler->method("getRace")->willReturn($configuration === null ? null : new Race(name: "Elf", configuration: $configuration));

        $health = $this->createMock(HealthHandler::class);

        if ($turns !== null && $turns !== 0) {
            $health->expects($this->once())->method("addTurns")->with($character, $turns);
        } else {
            $health->expects($this->never())->method("addTurns");
        }

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($hasRace && $raceClass === StandardRace::class && $configuration === null ? $this->once() : $this->never())
            ->method("critical")->with("Race disappeared");

        $this->createStandardRace(logger: $logger, health: $health, race: $raceHandler)->onNewDayEvent($event);

        if ($turns !== null && $turns !== 0) {
            $this->assertCount(1, $stage->paragraphs);
            $this->assertSame(["value" => $turns], $stage->paragraphs["lotgd2.paragraph.StandardRace.onNewDay"]->context);
        } else {
            $this->assertSame([], $stage->paragraphs);
        }
    }

    #[TestWith([null, ["goldFactor" => 2.0], 5, 7])]
    #[TestWith([StandardRace::class, null, 5, 7])]
    #[TestWith([StandardRace::class, [], 5, 7])]
    #[TestWith([StandardRace::class, ["goldFactor" => 1.5, "experienceFactor" => 0.5], 8, 4])]
    #[TestWith([StandardRace::class, ["goldFactor" => 0.0, "experienceFactor" => 2.0], 0, 14])]
    public function testLootEvent(?string $raceClass, ?array $configuration, int $gold, int $experience): void
    {
        $character = new Character();
        $bag = new LootBag();
        $goldPosition = new LootPosition(WealthHandler::GoldLoot, ["maxValue" => 5, "other" => "kept"]);
        $experiencePosition = new LootPosition(StatsHandler::ExperienceLoot, ["experience" => 7, "other" => "kept"]);
        $bag->add($goldPosition);
        $bag->add($experiencePosition);
        $handler = $this->createStub(RaceHandler::class);
        $handler->method("getRaceClass")->willReturn($raceClass);
        $handler->method("getRaceConfiguration")->willReturn($configuration);
        $this->createStandardRace(race: $handler)->onLootBagFill($this->createLootEvent($character, $bag));
        $expectedGold = ["maxValue" => $gold, "other" => "kept"];
        $expectedExperience = ["experience" => $experience, "other" => "kept"];

        if ($raceClass === StandardRace::class && isset($configuration["goldFactor"])) {
            $expectedGold["mod.StandardRace"] = $configuration["goldFactor"];
        }

        if ($raceClass === StandardRace::class && isset($configuration["experienceFactor"])) {
            $expectedExperience["mod.StandardRace"] = $configuration["experienceFactor"];
        }

        $this->assertSame($expectedGold, $goldPosition->loot);
        $this->assertSame($expectedExperience, $experiencePosition->loot);
    }

    public function testMissingLootPositions(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method("info");
        $standard = $this->createStandardRace(logger: $logger);
        $bag = new LootBag();
        $standard->changeGoldLoot(["goldFactor" => 1.5], $bag);
        $standard->changeExperienceReward(["experienceFactor" => 1.5], $bag);

        $this->assertSame([], $bag->positions);
    }
}