<?php

namespace App\Entity;

use App\Repository\ProductVariantRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductVariantRepository::class)]
#[ORM\Table(name: 'product_variants')]
#[ORM\UniqueConstraint(name: 'uniq_variant_sku', columns: ['sku'])]
#[ORM\Index(columns: ['barcode'], name: 'idx_variant_barcode')]
class ProductVariant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'variants')]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\Column(length: 64)]
    private string $sku;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $barcode = null;

    #[ORM\Column(length: 120)]
    private string $variantName;

    /** @var array<string, string> e.g. ["color" => "red", "size" => "M"] */
    #[ORM\Column(type: 'json')]
    private array $attributes = [];

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $basePrice;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $discountPercent = null;

    #[ORM\Column]
    private bool $active = true;

    public function __construct(Product $product, string $sku, string $variantName, string $basePrice)
    {
        $this->product = $product;
        $this->sku = $sku;
        $this->variantName = $variantName;
        $this->basePrice = $basePrice;
        $product->addVariant($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getProduct(): Product { return $this->product; }
    public function getSku(): string { return $this->sku; }
    public function getBarcode(): ?string { return $this->barcode; }
    public function setBarcode(?string $barcode): void { $this->barcode = $barcode; }
    public function getVariantName(): string { return $this->variantName; }

    /** @return array<string, string> */
    public function getAttributes(): array { return $this->attributes; }
    /** @param array<string, string> $attributes */
    public function setAttributes(array $attributes): void { $this->attributes = $attributes; }

    public function getBasePrice(): string { return $this->basePrice; }
    public function setBasePrice(string $price): void { $this->basePrice = $price; }
    public function getDiscountPercent(): ?string { return $this->discountPercent; }
    public function setDiscountPercent(?string $percent): void { $this->discountPercent = $percent; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): void { $this->active = $active; }

    public function effectivePrice(): string
    {
        if ($this->discountPercent === null) {
            return $this->basePrice;
        }
        $price = (float) $this->basePrice * (1 - (float) $this->discountPercent / 100);

        return number_format($price, 2, '.', '');
    }
}
