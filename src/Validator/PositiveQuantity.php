<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
final class PositiveQuantity extends Constraint
{
    public string $message = 'Quantity must be a positive integer, got {{ value }}.';
}
