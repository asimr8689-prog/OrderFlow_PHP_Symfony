<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/** SKU format: 3-5 uppercase letters, a dash, then 4-10 alphanumerics. */
#[\Attribute]
final class ValidSku extends Constraint
{
    public string $message = '"{{ value }}" is not a valid SKU (expected format like ABC-00001).';
    public string $pattern = '/^[A-Z]{3,5}-[A-Z0-9]{4,10}$/';
}
