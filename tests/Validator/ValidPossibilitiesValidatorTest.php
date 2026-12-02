<?php
declare(strict_types=1);

namespace LotGD2\Tests\Validator;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Validator\ValidPossibilities;
use LotGD2\Validator\ValidPossibilitiesValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

#[CoversClass(ValidPossibilities::class)]
#[CoversClass(ValidPossibilitiesValidator::class)]
#[CoversClass(Possibilities::class)]
class ValidPossibilitiesValidatorTest extends TestCase
{
    public function testValidWeights(): void
    {
        $validator = Validation::createValidator();
        $constraint = new ValidPossibilities();
        foreach ([new Possibilities(3, [10, 20], 100), new Possibilities(3, [10, 20, 70], 100), new Possibilities(3, [10, 20, 20], 100)] as $value) {
            self::assertCount(0, $validator->validate($value, $constraint));
        }
        self::assertCount(0, $validator->validate(null, $constraint));
    }

    public function testInvalidWeights(): void
    {
        $validator = Validation::createValidator();
        $constraint = new ValidPossibilities();
        $tooMany = new Possibilities(3, [80, 30], 100);
        $wrongTotal = new Possibilities(3, [10, 20, 70], 100);
        $wrongTotal->totalWeights = 101;
        foreach ([$tooMany, $wrongTotal] as $value) {
            $violations = $validator->validate($value, $constraint);
            self::assertCount(1, $violations);
            self::assertSame('weights', $violations[0]->getPropertyPath());
            self::assertSame($constraint->sumMessage, $violations[0]->getMessage());
        }

        $wrongCount = new Possibilities(3, [10, 20], 100);
        $wrongCount->outcomes = 4;
        $violations = $validator->validate($wrongCount, $constraint);
        self::assertCount(1, $violations);
        self::assertSame('weights', $violations[0]->getPropertyPath());
        self::assertSame($constraint->countMessage, $violations[0]->getMessage());
    }

    public function testIncompleteValuesAreLeftToPropertyConstraints(): void
    {
        $validator = Validation::createValidator();
        $constraint = new ValidPossibilities();
        self::assertCount(0, $validator->validate(new Possibilities(3, [10, null], 100), $constraint));
        self::assertCount(0, $validator->validate(new Possibilities(3, [10, 20], null), $constraint));
    }

    public function testAttributeValidation(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        self::assertCount(0, $validator->validate(new Possibilities(3, [10, 20], 100)));
        $violations = $validator->validate(new Possibilities(3, [80, 30], 100));
        self::assertCount(1, $violations);
        self::assertSame('weights', $violations[0]->getPropertyPath());
    }
}