<?php

namespace App\Dto\Request;

use App\Validator\PositiveQuantity;
use Symfony\Component\Validator\Constraints as Assert;

final class OrderLineRequest
{
    #[Assert\NotBlank]
    public string $sku;

    #[PositiveQuantity]
    public int $quantity;
}
