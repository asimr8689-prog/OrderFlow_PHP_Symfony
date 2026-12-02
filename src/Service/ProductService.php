<?php

namespace App\Service;

use App\Entity\Organization;
use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Exception\DuplicateSkuException;
use App\Repository\ProductRepository;
use App\Repository\ProductVariantRepository;
use Doctrine\ORM\EntityManagerInterface;

class ProductService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductRepository $products,
        private readonly ProductVariantRepository $variants,
    ) {
    }

    public function createProduct(Organization $organization, string $name, ?string $description = null): Product
    {
        $product = new Product($organization, $name);
        $product->setDescription($description);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    public function addVariant(Product $product, string $sku, string $variantName, string $basePrice, ?string $barcode = null): ProductVariant
    {
        if ($this->variants->findOneBySku($sku) !== null) {
            throw new DuplicateSkuException($sku);
        }
        $variant = new ProductVariant($product, $sku, $variantName, $basePrice);
        $variant->setBarcode($barcode);
        $this->em->persist($variant);
        $this->em->flush();

        return $variant;
    }

    /**
     * @return array{items: Product[], total: int, page: int, limit: int}
     */
    public function search(Organization $organization, ?string $term, ?int $categoryId, int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        return [
            'items' => $this->products->search($organization, $term, $categoryId, $page, $limit),
            'total' => $this->products->countSearch($organization, $term, $categoryId),
            'page' => $page,
            'limit' => $limit,
        ];
    }
}
