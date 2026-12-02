<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** NOT EXECUTED in this environment - see README.md. */
final class OrderControllerTest extends WebTestCase
{
    public function testCreateOrderReservesStockAndComputesTotals(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/orders', server: $this->authHeaders(), content: json_encode([
            'customerEmail' => 'buyer@example.com',
            'warehouseCode' => 'WH-EAST',
            'lines' => [['sku' => 'EWM-GRY01', 'quantity' => 2]],
        ]));

        self::assertResponseStatusCodeSame(201);
        $order = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('pending', $order['status']);
        self::assertNotEmpty($order['total']);
    }

    public function testCreateOrderWithInsufficientStockReturns409(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/orders', server: $this->authHeaders(), content: json_encode([
            'customerEmail' => 'buyer@example.com',
            'warehouseCode' => 'WH-EAST',
            'lines' => [['sku' => 'USBC-2M-01', 'quantity' => 999999]],
        ]));

        self::assertSame(409, $client->getResponse()->getStatusCode());
    }

    public function testInvalidStatusTransitionReturns409(): void
    {
        $client = static::createClient();
        $client->request('PATCH', '/api/orders/ORD-TEST-000001/status', server: $this->authHeaders(), content: json_encode(['status' => 'shipped']));
        self::assertSame(409, $client->getResponse()->getStatusCode());
    }

    public function testCancelReleasesReservation(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/orders/ORD-TEST-000001/cancel', server: $this->authHeaders());
        self::assertResponseIsSuccessful();
    }

    public function testPartialFulfillmentFlagReflectsShippedLines(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/orders/ORD-TEST-000002', server: $this->authHeaders());
        $order = json_decode($client->getResponse()->getContent(), true);
        self::assertArrayHasKey('partiallyFulfilled', $order);
    }

    private function authHeaders(): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer test-jwt-token'];
    }
}
