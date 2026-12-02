<?php

namespace App\Controller\Api;

use App\Dto\Request\CreateProductRequest;
use App\Dto\Request\CreateVariantRequest;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Security\ProductVoter;
use App\Service\ProductService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/products')]
final class ProductController
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $term = $request->query->get('q');
        $categoryId = $request->query->get('category_id') ? (int) $request->query->get('category_id') : null;
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));

        $result = $this->productService->search($user->getOrganization(), $term, $categoryId, $page, $limit);

        return new JsonResponse(json_decode($this->serializer->serialize($result, 'json'), true));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->security->isGranted(ProductVoter::MANAGE) || throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException();

        /** @var CreateProductRequest $dto */
        $dto = $this->serializer->deserialize($request->getContent(), CreateProductRequest::class, 'json');
        $this->assertValid($dto);

        $user = $this->security->getUser();
        $product = $this->productService->createProduct($user->getOrganization(), $dto->name, $dto->description);
        if ($dto->categoryId !== null) {
            $category = $this->categories->find($dto->categoryId);
            $product->setCategory($category);
            $this->em->flush();
        }

        return new JsonResponse(['id' => $product->getId(), 'name' => $product->getName()], 201);
    }

    #[Route('/{id}/variants', methods: ['POST'])]
    public function addVariant(int $id, Request $request): JsonResponse
    {
        $this->security->isGranted(ProductVoter::MANAGE) || throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException();

        $product = $this->products->find($id);
        if ($product === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        /** @var CreateVariantRequest $dto */
        $dto = $this->serializer->deserialize($request->getContent(), CreateVariantRequest::class, 'json');
        $this->assertValid($dto);

        $variant = $this->productService->addVariant($product, $dto->sku, $dto->variantName, number_format($dto->basePrice, 2, '.', ''), $dto->barcode);
        $variant->setAttributes($dto->attributes);
        $this->em->flush();

        return new JsonResponse(['id' => $variant->getId(), 'sku' => $variant->getSku()], 201);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        return new JsonResponse([
            'id' => $product->getId(),
            'name' => $product->getName(),
            'description' => $product->getDescription(),
            'variants' => array_map(
                static fn ($v) => ['id' => $v->getId(), 'sku' => $v->getSku(), 'price' => $v->effectivePrice()],
                $product->getVariants()->toArray(),
            ),
        ]);
    }

    private function assertValid(object $dto): void
    {
        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
            throw new \App\Exception\ValidationFailedException($errors);
        }
    }
}
