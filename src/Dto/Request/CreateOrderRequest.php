<?php

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateOrderRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $customerEmail;

    public ?string $customerName = null;

    #[Assert\NotBlank]
    public string $warehouseCode;

    /** @var OrderLineRequest[] */
    #[Assert\NotBlank]
    #[Assert\Valid]
    #[Assert\Count(min: 1)]
    public array $lines = [];

    #[Assert\Range(min: 0, max: 100)]
    public ?float $discountPercent = null;

    public ?string $shippingAddress = null;
}
