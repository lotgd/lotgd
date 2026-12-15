<?php
declare(strict_types=1);

namespace LotGD2\Tests\Entity\DataObject;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Validator\ValidPossibilities;
use LotGD2\Validator\ValidPossibilitiesValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Validator\Validation;

#[CoversClass(Possibilities::class)]
#[CoversClass(ValidPossibilities::class)]
#[CoversClass(ValidPossibilitiesValidator::class)]
class PossibilitiesTest extends TestCase
{
    #[TestWith([3, [10, 20], [10, 20, 70], 100, false])]
    #[TestWith([3, [10., 20.], [10., 20., 70.], 100, true])]
    #[TestWith([3, [0.1, 10.7], [0.1, 10.7, 55.9], 66.7, true])]
    public function testImplicitFinalWeight(
        int $outcomes,
        array $weights,
        array $allWeights,
        int|float $totalWeights,
        bool $testFloats
    ): void {
        $possibilities = new Possibilities($outcomes, $weights, $totalWeights);

        $this->assertSame($outcomes, $possibilities->outcomes);
        $this->assertSame($weights, $possibilities->weights);

        if ($testFloats === false) {
            $this->assertSame($allWeights, $possibilities->allWeights);
            $this->assertSame($totalWeights, $possibilities->totalWeights);
        } else {
            $expectedAllWeightsSum = array_sum($allWeights);
            $actualAllWeightsSum = array_sum($possibilities->allWeights);

            $this->assertEqualsWithDelta($expectedAllWeightsSum, $actualAllWeightsSum, 1e-6);
        }
    }

    public function testExplicitWeightsDetermineTotal(): void
    {
        $possibilities = new Possibilities(3, [10, 20, 30], 100);

        $this->assertSame([10, 20, 30], $possibilities->allWeights);
        $this->assertSame(60, $possibilities->totalWeights);

        $possibilities->setWeights([5, 15, 20]);
        $this->assertSame([5, 15, 20], $possibilities->weights);
        $this->assertSame(40, $possibilities->totalWeights);

        $possibilities->setWeights([10, 20]);
        $this->assertSame(40, $possibilities->totalWeights);
        $this->assertSame([10, 20, 10], $possibilities->allWeights);
    }

    #[TestWith([[1], 'Too few weights. Expected 3 or one less.'])]
    #[TestWith([[1, 2, 3, 4], 'Too many weights. Expected 3 or one less.'])]
    public function testRejectsWrongWeightCount(array $weights, string $message): void
    {
        $initialWeights = [10, 20];
        $initialTotalWeights = 100;

        $possibilities = new Possibilities(3, $initialWeights, $initialTotalWeights);

        try {
            $possibilities->setWeights($weights);
            $this->fail('Expected an invalid weight count to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame($initialWeights, $possibilities->weights);
            $this->assertSame($initialTotalWeights, $possibilities->totalWeights);
        }
    }

    public function testAllWeightsRejectsChangedOutcomeCount(): void
    {
        $possibilities = new Possibilities(3, [10, 20], 100);
        $possibilities->outcomes = 4;

        $this->expectException(\InvalidArgumentException::class);
        $possibilities->allWeights;
    }

    #[TestWith([1, 0])]
    #[TestWith([10, 1])]
    #[TestWith([11, 2])]
    #[TestWith([100, 2])]
    #[TestWith([10000, 4])]
    #[TestWith([null, 0])]
    public function testPrecision(?int $total, int $expected): void
    {
        $possibilities = new Possibilities(2, [1], $total);

        $this->assertSame($expected, $possibilities->precision());
    }

    /**
     * Adds test to check if property validation works as expected.
     * Protects against accidental change.
     * @return void
     */
    public function testPropertyValidation(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $possibilities = new Possibilities(3, [10, 20], 100);
        $this->assertCount(0, $validator->validate($possibilities));

        $possibilities->outcomes = 1;
        $possibilities->totalWeights = 0;
        $paths = [];
        foreach ($validator->validate($possibilities) as $violation) {
            $paths[] = $violation->getPropertyPath();
        }
        $this->assertContains('outcomes', $paths);
        $this->assertContains('totalWeights', $paths);

        $possibilities = new Possibilities(3, [-1, null], 100);
        $paths = [];
        foreach ($validator->validate($possibilities) as $violation) {
            $paths[] = $violation->getPropertyPath();
        }
        $this->assertContains('weights[0]', $paths);
        $this->assertContains('weights[1]', $paths);
    }

    /**
     * Can it safely be restored from JSON?
     * @param array $weights
     * @param int $total
     * @param array $allWeights
     * @return void
     * @throws \JsonException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    #[TestWith([[10, 20], 100, [10, 20, 70]])]
    #[TestWith([[10, 20, 30], 60, [10, 20, 30]])]
    public function testJsonRoundTrip(array $weights, int $total, array $allWeights): void
    {
        $serializer = new Serializer([new ObjectNormalizer()], [new JsonEncoder()]);
        $possibilities = new Possibilities(3, $weights, $total);

        $json = $serializer->serialize($possibilities, 'json');
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(3, $decoded['outcomes']);
        $this->assertSame($weights, $decoded['weights']);
        $this->assertSame($total, $decoded['totalWeights']);

        $restored = $serializer->deserialize($json, Possibilities::class, 'json');
        $this->assertInstanceOf(Possibilities::class, $restored);
        $this->assertSame(3, $restored->outcomes);
        $this->assertSame($weights, $restored->weights);
        $this->assertSame($total, $restored->totalWeights);
        $this->assertSame($allWeights, $restored->allWeights);
    }
}
