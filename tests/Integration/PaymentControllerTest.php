<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** NOT EXECUTED in this environment - see README.md. */
final class PaymentControllerTest extends WebTestCase
{
    public function testDuplicateChargeWithSameIdempotencyKeyReturns409(): void
    {
        $client = static::createClient();
        $payload = json_encode(['orderNumber' => 'ORD-TEST-000003', 'idempotencyKey' => 'fixed-key-1']);

        $client->request('POST', '/api/payments/charge', server: $this->auth(), content: $payload);
        self::assertResponseStatusCodeSame(201);

        $client->request('POST', '/api/payments/charge', server: $this->auth(), content: $payload);
        self::assertSame(409, $client->getResponse()->getStatusCode());
    }

    public function testRefundExceedingPaymentReturns422(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/payments/1/refund', server: $this->auth(), content: json_encode(['amount' => 999999.00]));
        self::assertSame(422, $client->getResponse()->getStatusCode());
    }

    private function auth(): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer test-jwt-token'];
    }
}
