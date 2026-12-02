<?php

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateProductRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    public string $name;

    public ?string $description = null;

    public ?int $categoryId = null;
}
