<?php

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterUserRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email;

    #[Assert\NotBlank]
    #[Assert\Length(min: 10)]
    public string $password;

    #[Assert\NotBlank]
    public string $fullName;

    #[Assert\NotBlank]
    public string $organizationSlug;

    public string $role = 'ROLE_VIEWER';
}
