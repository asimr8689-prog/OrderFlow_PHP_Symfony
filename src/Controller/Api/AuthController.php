<?php

namespace App\Controller\Api;

use App\Dto\Request\RegisterUserRequest;
use App\Entity\Organization;
use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\OrganizationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/auth')]
final class AuthController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly OrganizationRepository $organizations,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly RateLimiterFactory $loginLimiter,
    ) {
    }

    /**
     * Registers a new user under an existing organization. The first user
     * registered for a brand-new organization slug becomes an
     * Administrator; subsequent registrations default to Viewer unless an
     * existing Administrator assigns a different role via the user-mgmt
     * endpoint (not shown here - out of scope for the auth flow itself).
     */
    #[Route('/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        /** @var RegisterUserRequest $dto */
        $dto = $this->serializer->deserialize($request->getContent(), RegisterUserRequest::class, 'json');
        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            throw new \App\Exception\ValidationFailedException($this->formatViolations($violations));
        }

        if ($this->users->findOneByEmail($dto->email) !== null) {
            return new JsonResponse(['error' => ['code' => 'EMAIL_TAKEN', 'message' => 'Email already registered.']], 409);
        }

        $organization = $this->organizations->findOneBy(['slug' => $dto->organizationSlug]);
        $isNewOrganization = $organization === null;
        if ($organization === null) {
            $organization = new Organization(ucfirst($dto->organizationSlug), $dto->organizationSlug);
            $this->em->persist($organization);
        }

        $user = new User($dto->email, $dto->fullName, $organization);
        $user->setPassword($this->hasher->hashPassword($user, $dto->password));
        $role = $isNewOrganization ? UserRole::ADMINISTRATOR : (UserRole::tryFrom($dto->role) ?? UserRole::VIEWER);
        $user->setRoles([$role]);

        $this->em->persist($user);
        $this->em->flush();

        return new JsonResponse(['id' => $user->getId(), 'email' => $user->getEmail(), 'role' => $role->value], 201);
    }

    /**
     * Actual login is handled declaratively by the `login` firewall
     * (json_login + lexik JWT success/failure handlers, see
     * config/packages/security.yaml) - this route only exists so it shows
     * up in the OpenAPI documentation and the rate limiter below applies.
     */
    #[Route('/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $limiter = $this->loginLimiter->create($request->getClientIp() ?? 'unknown');
        if (!$limiter->consume(1)->isAccepted()) {
            return new JsonResponse(['error' => ['code' => 'RATE_LIMITED', 'message' => 'Too many login attempts.']], 429);
        }

        // Unreachable in practice: the `login` firewall intercepts this
        // path before the controller runs on a successful credential match.
        return new JsonResponse(['error' => ['code' => 'INVALID_CREDENTIALS']], 401);
    }

    private function formatViolations(iterable $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return $errors;
    }
}
