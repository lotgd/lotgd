<?php
declare(strict_types=1);

namespace LotGD2\Validator;

use LotGD2\Entity\DataObject\Possibilities;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class ValidPossibilitiesValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidPossibilities) {
            throw new UnexpectedTypeException($constraint, ValidPossibilities::class);
        }

        if ($value === null) {
            return;
        }

        if (!$value instanceof Possibilities) {
            throw new UnexpectedValueException($value, Possibilities::class);
        }

        $weights = $value->weights;
        $count = count($weights);

        if ($weights === null) {
            return;
        }

        if ($value->outcomes === null or ($count !== $value->outcomes and $count !== $value->outcomes - 1)) {
            $this->context->buildViolation($constraint->countMessage)->atPath('weights')->addViolation();
            return;
        }

        if ($value->totalWeights !== null and array_all($weights, fn($number) => is_numeric($number))
            and (array_sum($weights) - $value->totalWeights > PHP_FLOAT_EPSILON
                or ($count === $value->outcomes and abs(array_sum($weights) - $value->totalWeights) > PHP_FLOAT_EPSILON))) {
            $this->context->buildViolation($constraint->sumMessage)->atPath('weights')->addViolation();
        }
    }
}