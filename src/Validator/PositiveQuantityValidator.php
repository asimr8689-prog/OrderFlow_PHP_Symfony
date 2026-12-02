<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class PositiveQuantityValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof PositiveQuantity) {
            throw new \InvalidArgumentException('Unexpected constraint type.');
        }

        if ($value === null) {
            return;
        }

        if (!is_int($value) || $value <= 0) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', (string) $value)
                ->addViolation();
        }
    }
}
