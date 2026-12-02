<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\InventoryItem;
use App\Entity\Organization;
use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Entity\User;
use App\Entity\Warehouse;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Realistic seed data (spec 4): one organization, four users (one per
 * role), two warehouses, a small catalog with variants, and starting
 * inventory levels - including one intentionally low-stock SKU so the
 * low-stock report/alert path has something to show out of the box.
 */
final class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $org = new Organization('Acme Retail Co', 'acme-retail');
        $manager->persist($org);

        $roles = [
            'admin@acme-retail.test' => UserRole::ADMINISTRATOR,
            'inventory@acme-retail.test' => UserRole::INVENTORY_MANAGER,
            'sales@acme-retail.test' => UserRole::SALES_MANAGER,
            'viewer@acme-retail.test' => UserRole::VIEWER,
        ];
        foreach ($roles as $email => $role) {
            $user = new User($email, ucfirst(explode('@', $email)[0]), $org);
            $user->setPassword($this->hasher->hashPassword($user, 'ChangeMe123!'));
            $user->setRoles([$role]);
            $manager->persist($user);
        }

        $electronics = new Category('Electronics');
        $accessories = new Category('Accessories', $electronics);
        $manager->persist($electronics);
        $manager->persist($accessories);

        $warehouseEast = new Warehouse($org, 'WH-EAST', 'East Coast Fulfillment Center');
        $warehouseEast->setAddress('100 Logistics Way, Newark, NJ');
        $warehouseWest = new Warehouse($org, 'WH-WEST', 'West Coast Fulfillment Center');
        $warehouseWest->setAddress('200 Dock St, Oakland, CA');
        $manager->persist($warehouseEast);
        $manager->persist($warehouseWest);

        $catalog = [
            ['name' => 'Wireless Noise-Cancelling Headphones', 'category' => $electronics, 'variants' => [
                ['sku' => 'WNCH-BLK01', 'name' => 'Black', 'price' => '199.99', 'onHand' => 150, 'reserved' => 12],
                ['sku' => 'WNCH-WHT01', 'name' => 'White', 'price' => '199.99', 'onHand' => 80, 'reserved' => 5],
            ]],
            ['name' => 'USB-C Fast Charging Cable (2m)', 'category' => $accessories, 'variants' => [
                ['sku' => 'USBC-2M-01', 'name' => '2 meter', 'price' => '14.99', 'onHand' => 8, 'reserved' => 3], // intentionally low stock
            ]],
            ['name' => 'Mechanical Keyboard - RGB', 'category' => $electronics, 'variants' => [
                ['sku' => 'MKRGB-TKL1', 'name' => 'Tenkeyless', 'price' => '129.00', 'discount' => '10.00', 'onHand' => 60, 'reserved' => 0],
                ['sku' => 'MKRGB-FULL1', 'name' => 'Full size', 'price' => '149.00', 'onHand' => 40, 'reserved' => 0],
            ]],
            ['name' => 'Ergonomic Wireless Mouse', 'category' => $accessories, 'variants' => [
                ['sku' => 'EWM-GRY01', 'name' => 'Gray', 'price' => '39.99', 'onHand' => 200, 'reserved' => 20],
            ]],
        ];

        foreach ($catalog as $productData) {
            $product = new Product($org, $productData['name']);
            $product->setCategory($productData['category']);
            $manager->persist($product);

            foreach ($productData['variants'] as $variantData) {
                $variant = new ProductVariant($product, $variantData['sku'], $variantData['name'], $variantData['price']);
                if (isset($variantData['discount'])) {
                    $variant->setDiscountPercent($variantData['discount']);
                }
                $manager->persist($variant);

                $item = new InventoryItem($variant, $warehouseEast);
                $item->setQuantityOnHand($variantData['onHand']);
                $item->setQuantityReserved($variantData['reserved']);
                $item->setLowStockThreshold(10);
                $manager->persist($item);
            }
        }

        $manager->flush();
    }
}
