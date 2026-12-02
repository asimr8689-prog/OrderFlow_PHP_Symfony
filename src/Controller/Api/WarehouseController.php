<?php

namespace App\Controller\Api;

use App\Entity\Warehouse;
use App\Repository\WarehouseRepository;
use App\Service\StockTransferService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/warehouses')]
final class WarehouseController
{
    public function __construct(
        private readonly WarehouseRepository $warehouses,
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse(array_map(
            static fn (Warehouse $w) => ['id' => $w->getId(), 'code' => $w->getCode(), 'name' => $w->getName(), 'active' => $w->isActive()],
            $this->warehouses->findAll(),
        ));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $user = $this->security->getUser();
        $warehouse = new Warehouse($user->getOrganization(), (string) $data['code'], (string) $data['name']);
        $warehouse->setAddress($data['address'] ?? null);
        $this->em->persist($warehouse);
        $this->em->flush();

        return new JsonResponse(['id' => $warehouse->getId()], 201);
    }
}
