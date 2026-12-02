<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** NOT EXECUTED in this environment - see README.md. */
final class InventoryControllerTest extends WebTestCase
{
    public function testAdjustBelowZeroReturns409(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/inventory/USBC-2M-01/WH-EAST/adjust', server: $this->auth(), content: json_encode(['delta' => -100000]));
        self::assertSame(409, $client->getResponse()->getStatusCode());
    }

    public function testTransferBetweenWarehousesSucceeds(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/inventory/transfer', server: $this->auth(), content: json_encode([
            'sku' => 'EWM-GRY01',
            'sourceWarehouseCode' => 'WH-EAST',
            'destinationWarehouseCode' => 'WH-WEST',
            'quantity' => 10,
        ]));
        self::assertResponseStatusCodeSame(201);
    }

    public function testTransferWithInsufficientSourceStockReturns409(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/inventory/transfer', server: $this->auth(), content: json_encode([
            'sku' => 'EWM-GRY01',
            'sourceWarehouseCode' => 'WH-EAST',
            'destinationWarehouseCode' => 'WH-WEST',
            'quantity' => 999999,
        ]));
        self::assertSame(409, $client->getResponse()->getStatusCode());
    }

    public function testViewerRoleCannotManageStock(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/inventory/EWM-GRY01/WH-EAST/receive', server: $this->authAs('viewer@acme-retail.test'), content: json_encode(['quantity' => 5]));
        self::assertSame(403, $client->getResponse()->getStatusCode());
    }

    private function auth(): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer test-jwt-token'];
    }

    private function authAs(string $email): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer test-jwt-token-for-'.$email];
    }
}
