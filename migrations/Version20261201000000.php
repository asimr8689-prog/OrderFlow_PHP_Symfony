<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial OrderFlow schema (MySQL 8).
 *
 * Notes on constraints deliberately added beyond the bare minimum:
 *  - inventory_items has a CHECK constraint so quantity_on_hand and
 *    (quantity_on_hand - quantity_reserved) can never go negative at the
 *    database layer, as a last line of defense behind the application-level
 *    checks in InventoryMathService.
 *  - payments.idempotency_key is UNIQUE, which is what actually prevents
 *    duplicate payment processing under concurrent requests (the
 *    application-level check in PaymentMathService can race; the unique
 *    index cannot).
 *  - product_variants.sku and warehouses.code are UNIQUE.
 *  - orders.order_number and shipments.tracking_reference are UNIQUE.
 */
final class Version20261201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'OrderFlow initial schema: organizations, users, catalog, inventory, orders, payments, shipments, audit log.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE TABLE organizations (
    id BIGINT AUTO_INCREMENT NOT NULL,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(32) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE INDEX uniq_org_name (name),
    UNIQUE INDEX uniq_org_slug (slug),
    PRIMARY KEY(id)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE users (
    id BIGINT AUTO_INCREMENT NOT NULL,
    organization_id BIGINT NOT NULL,
    email VARCHAR(180) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL,
    roles JSON NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    UNIQUE INDEX uniq_user_email (email),
    INDEX idx_user_org (organization_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_user_org FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE categories (
    id BIGINT AUTO_INCREMENT NOT NULL,
    parent_id BIGINT DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    INDEX idx_category_parent (parent_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_category_parent FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE products (
    id BIGINT AUTO_INCREMENT NOT NULL,
    organization_id BIGINT NOT NULL,
    category_id BIGINT DEFAULT NULL,
    name VARCHAR(180) NOT NULL,
    description LONGTEXT DEFAULT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    INDEX idx_products_name (name),
    INDEX idx_product_org (organization_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_product_org FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE,
    CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE product_variants (
    id BIGINT AUTO_INCREMENT NOT NULL,
    product_id BIGINT NOT NULL,
    sku VARCHAR(64) NOT NULL,
    barcode VARCHAR(64) DEFAULT NULL,
    variant_name VARCHAR(120) NOT NULL,
    attributes JSON NOT NULL,
    base_price NUMERIC(10, 2) NOT NULL,
    discount_percent NUMERIC(5, 2) DEFAULT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE INDEX uniq_variant_sku (sku),
    INDEX idx_variant_barcode (barcode),
    INDEX idx_variant_product (product_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE warehouses (
    id BIGINT AUTO_INCREMENT NOT NULL,
    organization_id BIGINT NOT NULL,
    code VARCHAR(16) NOT NULL,
    name VARCHAR(160) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE INDEX uniq_warehouse_code (code),
    INDEX idx_warehouse_org (organization_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_warehouse_org FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE inventory_items (
    id BIGINT AUTO_INCREMENT NOT NULL,
    product_variant_id BIGINT NOT NULL,
    warehouse_id BIGINT NOT NULL,
    quantity_on_hand INT NOT NULL DEFAULT 0,
    quantity_reserved INT NOT NULL DEFAULT 0,
    low_stock_threshold INT NOT NULL DEFAULT 10,
    version INT NOT NULL DEFAULT 1,
    UNIQUE INDEX uniq_inventory_variant_warehouse (product_variant_id, warehouse_id),
    INDEX idx_inventory_warehouse (warehouse_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_inventory_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses (id) ON DELETE CASCADE,
    CONSTRAINT chk_inventory_non_negative CHECK (quantity_on_hand >= 0 AND quantity_reserved >= 0 AND quantity_on_hand >= quantity_reserved)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE stock_movements (
    id BIGINT AUTO_INCREMENT NOT NULL,
    product_variant_id BIGINT NOT NULL,
    warehouse_id BIGINT NOT NULL,
    type VARCHAR(32) NOT NULL,
    quantity_delta INT NOT NULL,
    resulting_quantity_on_hand INT NOT NULL,
    reference_type VARCHAR(64) DEFAULT NULL,
    reference_id BIGINT DEFAULT NULL,
    note LONGTEXT DEFAULT NULL,
    performed_by_id BIGINT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_movement_variant_warehouse (product_variant_id, warehouse_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_movement_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE CASCADE,
    CONSTRAINT fk_movement_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses (id) ON DELETE CASCADE,
    CONSTRAINT fk_movement_user FOREIGN KEY (performed_by_id) REFERENCES users (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE stock_transfers (
    id BIGINT AUTO_INCREMENT NOT NULL,
    product_variant_id BIGINT NOT NULL,
    source_warehouse_id BIGINT NOT NULL,
    destination_warehouse_id BIGINT NOT NULL,
    quantity INT NOT NULL,
    status VARCHAR(16) NOT NULL,
    initiated_by_id BIGINT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    completed_at DATETIME DEFAULT NULL,
    PRIMARY KEY(id),
    CONSTRAINT fk_transfer_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE CASCADE,
    CONSTRAINT fk_transfer_source FOREIGN KEY (source_warehouse_id) REFERENCES warehouses (id) ON DELETE CASCADE,
    CONSTRAINT fk_transfer_destination FOREIGN KEY (destination_warehouse_id) REFERENCES warehouses (id) ON DELETE CASCADE,
    CONSTRAINT fk_transfer_user FOREIGN KEY (initiated_by_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_transfer_different_warehouses CHECK (source_warehouse_id <> destination_warehouse_id)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE orders (
    id BIGINT AUTO_INCREMENT NOT NULL,
    organization_id BIGINT NOT NULL,
    order_number VARCHAR(32) NOT NULL,
    customer_email VARCHAR(180) NOT NULL,
    customer_name VARCHAR(180) DEFAULT NULL,
    status VARCHAR(16) NOT NULL,
    subtotal NUMERIC(10, 2) NOT NULL,
    tax_amount NUMERIC(10, 2) NOT NULL,
    shipping_amount NUMERIC(10, 2) NOT NULL,
    discount_amount NUMERIC(10, 2) NOT NULL,
    total_amount NUMERIC(10, 2) NOT NULL,
    shipping_address VARCHAR(255) DEFAULT NULL,
    fulfillment_warehouse_id BIGINT DEFAULT NULL,
    created_by_id BIGINT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT NULL,
    UNIQUE INDEX uniq_order_number (order_number),
    INDEX idx_order_status (status),
    INDEX idx_order_org (organization_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_order_org FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_warehouse FOREIGN KEY (fulfillment_warehouse_id) REFERENCES warehouses (id) ON DELETE SET NULL,
    CONSTRAINT fk_order_user FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE order_items (
    id BIGINT AUTO_INCREMENT NOT NULL,
    order_id BIGINT NOT NULL,
    product_variant_id BIGINT NOT NULL,
    quantity INT NOT NULL,
    unit_price NUMERIC(10, 2) NOT NULL,
    line_total NUMERIC(10, 2) NOT NULL,
    shipped_quantity INT NOT NULL DEFAULT 0,
    INDEX idx_order_item_order (order_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_order_item_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_item_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON DELETE RESTRICT,
    CONSTRAINT chk_order_item_shipped_within_quantity CHECK (shipped_quantity <= quantity)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE order_status_history (
    id BIGINT AUTO_INCREMENT NOT NULL,
    order_id BIGINT NOT NULL,
    from_status VARCHAR(16) DEFAULT NULL,
    to_status VARCHAR(16) NOT NULL,
    changed_by_id BIGINT DEFAULT NULL,
    changed_at DATETIME NOT NULL,
    note LONGTEXT DEFAULT NULL,
    INDEX idx_history_order (order_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_history_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by_id) REFERENCES users (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE stock_reservations (
    id BIGINT AUTO_INCREMENT NOT NULL,
    order_id BIGINT NOT NULL,
    inventory_item_id BIGINT NOT NULL,
    quantity INT NOT NULL,
    status VARCHAR(16) NOT NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME DEFAULT NULL,
    INDEX idx_reservation_order (order_id),
    INDEX idx_reservation_item (inventory_item_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_reservation_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE payments (
    id BIGINT AUTO_INCREMENT NOT NULL,
    order_id BIGINT NOT NULL,
    idempotency_key VARCHAR(80) NOT NULL,
    provider VARCHAR(32) NOT NULL,
    provider_reference VARCHAR(120) DEFAULT NULL,
    amount NUMERIC(10, 2) NOT NULL,
    status VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    processed_at DATETIME DEFAULT NULL,
    UNIQUE INDEX uniq_payment_idempotency_key (idempotency_key),
    INDEX idx_payment_order (order_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE refunds (
    id BIGINT AUTO_INCREMENT NOT NULL,
    payment_id BIGINT NOT NULL,
    amount NUMERIC(10, 2) NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    provider_reference VARCHAR(120) DEFAULT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_refund_payment (payment_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_refund_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE shipments (
    id BIGINT AUTO_INCREMENT NOT NULL,
    order_id BIGINT NOT NULL,
    warehouse_id BIGINT NOT NULL,
    shipping_provider VARCHAR(64) NOT NULL,
    tracking_reference VARCHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    delivered_at DATETIME DEFAULT NULL,
    UNIQUE INDEX uniq_tracking_reference (tracking_reference),
    INDEX idx_shipment_order (order_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_shipment_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_shipment_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses (id) ON DELETE RESTRICT
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE shipment_items (
    id BIGINT AUTO_INCREMENT NOT NULL,
    shipment_id BIGINT NOT NULL,
    order_item_id BIGINT NOT NULL,
    quantity INT NOT NULL,
    INDEX idx_shipment_item_shipment (shipment_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_shipment_item_shipment FOREIGN KEY (shipment_id) REFERENCES shipments (id) ON DELETE CASCADE,
    CONSTRAINT fk_shipment_item_order_item FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE RESTRICT
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE shipment_events (
    id BIGINT AUTO_INCREMENT NOT NULL,
    shipment_id BIGINT NOT NULL,
    status VARCHAR(20) NOT NULL,
    location VARCHAR(160) DEFAULT NULL,
    description LONGTEXT DEFAULT NULL,
    occurred_at DATETIME NOT NULL,
    INDEX idx_event_shipment (shipment_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_event_shipment FOREIGN KEY (shipment_id) REFERENCES shipments (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);

        $this->addSql(<<<'SQL'
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT NOT NULL,
    user_id BIGINT DEFAULT NULL,
    action VARCHAR(64) NOT NULL,
    entity_type VARCHAR(64) NOT NULL,
    entity_id BIGINT DEFAULT NULL,
    context JSON DEFAULT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_audit_entity (entity_type, entity_id),
    PRIMARY KEY(id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB;
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE audit_logs');
        $this->addSql('DROP TABLE shipment_events');
        $this->addSql('DROP TABLE shipment_items');
        $this->addSql('DROP TABLE shipments');
        $this->addSql('DROP TABLE refunds');
        $this->addSql('DROP TABLE payments');
        $this->addSql('DROP TABLE stock_reservations');
        $this->addSql('DROP TABLE order_status_history');
        $this->addSql('DROP TABLE order_items');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE stock_transfers');
        $this->addSql('DROP TABLE stock_movements');
        $this->addSql('DROP TABLE inventory_items');
        $this->addSql('DROP TABLE warehouses');
        $this->addSql('DROP TABLE product_variants');
        $this->addSql('DROP TABLE products');
        $this->addSql('DROP TABLE categories');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE organizations');
    }
}
