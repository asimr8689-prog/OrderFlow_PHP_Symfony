<?php

namespace App\Controller\Api;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/categories')]
final class CategoryController
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categories->findAll();

        return new JsonResponse(array_map(
            static fn (Category $c) => ['id' => $c->getId(), 'name' => $c->getName(), 'parentId' => $c->getParent()?->getId()],
            $categories,
        ));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $parent = isset($data['parentId']) ? $this->categories->find($data['parentId']) : null;
        $category = new Category((string) ($data['name'] ?? ''), $parent);
        $this->em->persist($category);
        $this->em->flush();

        return new JsonResponse(['id' => $category->getId()], 201);
    }
}
