<?php
declare(strict_types=1);

namespace LotGD2\Tests\Game\Random;

use LotGD2\Entity\DataObject\Chance;
use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Game\Random\DiceBag;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use PHPUnit\Framework\TestCase;
use Random\Engine;
use ValueError;

#[CoversClass(DiceBag::class)]
#[UsesClass(Possibilities::class)]
#[CoversFunction('LotGD2\cumSum')]
class DiceBagTest extends TestCase
{
    public function testIfSeedIsReturned(): void
    {
        $diceBag = new DiceBag(1337);
        $this->assertSame(1337, $diceBag->getSeed());
    }

    public function testIfThrowThrowsExceptionWhenTimesLessThanOne(): void
    {
        $diceBag = new DiceBag(1337);

        $this->expectException(ValueError::class);
        $diceBag->throw(6, times: 0);
    }

    public function testIfDiceBagReturnsExpectedNumbers(): void
    {
        $diceBag = new DiceBag(1337);

        $this->assertSame(6, $diceBag->throw(6, 6, 1));
        $this->assertSame(12, $diceBag->throw(6, 6, 2));

        $this->assertSame(2, $diceBag->throw(1, 6, 1));
        $this->assertSame(2, $diceBag->throw(1, 6, 1));
        $this->assertSame(3, $diceBag->throw(1, 6, 1));
        $this->assertSame(5, $diceBag->throw(1, 6, 1));
        $this->assertSame(6, $diceBag->throw(1, 6, 1));

        $this->assertSame(28, $diceBag->throw(1, 6, 10));
    }

    public function testIfChanceThrowsValueErrorWhenPrecisionIsBelow0(): void
    {
        $diceBag = new DiceBag(1337);

        $this->expectException(ValueError::class);
        $diceBag->chance(50, precision: -1);
    }

    public function testIfChanceAcceptsIntegerAsArgument(): void
    {
        $diceBag = new DiceBag(1337);
        $this->assertTrue($diceBag->chance(100));
        $this->assertFalse($diceBag->chance(0));

        $this->assertTrue($diceBag->chance(50));
        $this->assertFalse($diceBag->chance(50));
        $this->assertFalse($diceBag->chance(50));
    }
    public function testIfChanceAcceptsFloatsAsArgument(): void
    {
        $diceBag = new DiceBag(1337);
        $this->assertTrue($diceBag->chance(1.));
        $this->assertFalse($diceBag->chance(0));

        $this->assertFalse($diceBag->chance(0));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertTrue($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
        $this->assertFalse($diceBag->chance(0.1));
    }

    public function testIfChanceAcceptsChanceObjectAsArgument(): void
    {
        $diceBag = new DiceBag(1337);
        $chance = $this->createMock(Chance::class);
        $chance->expects($this->atLeastOnce())->method("chance")->willReturn(0.1);
        $chance->expects($this->atLeastOnce())->method("precision")->willReturn(2);

        $this->assertFalse($diceBag->chance($chance));
    }

    public function testIfPseudoBellReturnsInputMinEqualsMax(): void
    {
        $diceBag = new DiceBag(1337);

        $this->assertSame(10, $diceBag->pseudoBell(10, 10));
    }

    public function testIfPseusoBellReturnsExpectedNumbers(): void
    {
        $diceBag = new DiceBag(1337);

        $this->assertSame(1, $diceBag->pseudoBell(2));
        $this->assertSame(3, $diceBag->pseudoBell(1, 3));
        $this->assertSame(3, $diceBag->pseudoBell(3, 1));
    }

    public function testIfBellReturnsInputMinEqualsMax(): void
    {
        $diceBag = new DiceBag(1337);

        $this->assertSame(10., $diceBag->bell(10, 10));
    }
    public function testIfBellReturnsExpectedNumbers(): void
    {
        $diceBag = new DiceBag(1337);

        $this->assertEqualsWithDelta(1.66268, $diceBag->bell(1, 3), 1e-5);
        $this->assertEqualsWithDelta(4.52334, $diceBag->bell(6, 3), 1e-5);
    }

    public function testIfGetRandomStringsThrowsExceptionIfEmptyStringIsRequested(): void
    {
        $diceBag = new DiceBag(1337);
        $this->expectException(ValueError::class);

        $diceBag->getRandomString(0);
    }

    public function testIfGetRandomStringsThrowsExceptionIfAlphabetEmpty(): void
    {
        $diceBag = new DiceBag(1337);
        $this->expectException(ValueError::class);

        $diceBag->getRandomString(20, "");
    }

    public static function randomStringProvider(): array
    {
        return [
            [1337, [5, "A"], "AAAAA"],
            [1337, [5, "ABC"], "AABAC"],
            [1989, [5, "ABC"], "CAABB"],
            [1337, [10], "xmud9GpCdF"],
        ];
    }

    #[DataProvider("randomStringProvider")]
    public function testIfRandomStringReturnsExpectedValues(int $seed, array $arguments, string $result): void
    {
        $diceBag = new DiceBag($seed);

        $this->assertSame($result, $diceBag->getRandomString(... $arguments));
    }

    #[TestWith([1, [2]])]
    #[TestWith([2, [1, 3]])]
    #[TestWith([3, [1, 2, 3]])]
    public function testPickMethod(int $numberOfPicks, array $expectedResult): void
    {
        $diceBag = new DiceBag(1337);

        $inputArray = [
            "one" => 1,
            "two" => 2,
            "three" => 3,
        ];

        $picks = $diceBag->pick($inputArray, $numberOfPicks);

        $this->assertIsArray($picks);
        $this->assertCount($numberOfPicks, $picks);
        // This is expected given the random seed
        $this->assertSame($expectedResult, $picks);
    }

    #[TestWith([3, [10, 20], 100, 0, [False, False, True]])]
    #[TestWith([3, [10, 20], 100, 31., [False, False, True]])]
    #[TestWith([3, [10, 20], 100, 29.999, [False, True, False]])]
    #[TestWith([3, [10, 20], 100, 20.01, [False, True, False]])]
    #[TestWith([3, [10, 20], 100, 0.0, [True, False, False]])]
    #[TestWith([3, [10, 20], 100, 0.01, [True, False, False]])]
    #[TestWith([3, [10, 20], 100, 1., [True, False, False]])]
    #[TestWith([3, [100, 0], 100, 0, [True, False, False]])]
    #[TestWith([3, [100, 0], 1, 0, [True, False, False]])]
    #[TestWith([3, [0.1, 0.2], 1, 0.05, [True, False, False]])]
    #[TestWith([3, [0.1, 0.2], 1, 0.15, [False, True, False]])]
    #[TestWith([3, [0.1, 0.2], 1, 0.31, [False, False, True]])]
    #[TestWith([3, [0.1, 12.5], 100, 13.7, [False, False, True]])]
    #[TestWith([3, [10, 0], 100, 0, [False, False, True]])]
    public function testChanceDistributionMethod(
        int   $outcomes,
        array $weights,
        int|float $totalWeights,
        int|float $engineOutput,
        array $expectedResult,
    ): void
    {
        $engine = $this->createMock(Engine::class);
        $engine->expects($this->once())
            ->method('generate')
            ->willReturn(
                is_int($engineOutput)
                    ? pack('P', $engineOutput)
                    : pack('P',
                        $totalWeights === 1
                            ? (int)((1.0 - $engineOutput) * 2 ** 53) - 1
                            : (int)((100.0 - $engineOutput) / (2 ** -46)) - 1
                    )
            );

        $diceBag = new DiceBag(engine: $engine);

        $distribution = new Possibilities($outcomes, $weights, $totalWeights);

        $result = $diceBag->evaluatePossibilities($distribution);

        $this->assertIsArray($result);
        $this->assertCount($outcomes, $result);
        $this->assertContains(True, $result);
        $this->assertEquals($expectedResult, $result);
    }
}
