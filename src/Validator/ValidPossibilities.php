<?php
declare(strict_types=1);

namespace LotGD2\Validator;

use Symfony\Component\Validator\Constraint;

/**
 *
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class ValidPossibilities extends Constraint
{
    public string $countMessage = 'The number of weights must match the number of outcomes or be one less.';
    public string $sumMessage = 'The weights must not exceed the total and must add up to it when all outcomes are specified.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
