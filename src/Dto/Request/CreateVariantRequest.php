<?php

namespace App\Dto\Request;

use App\Validator\ValidSku;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateVariantRequest
{
    #[ValidSku]
    #[Assert\NotBlank]
    public string $sku;

    #[Assert\NotBlank]
    public string $variantName;

    #[Assert\Positive]
    public float $basePrice;

    public ?string $barcode = null;

    /** @var array<string, string> */
    public array $attributes = [];
}
