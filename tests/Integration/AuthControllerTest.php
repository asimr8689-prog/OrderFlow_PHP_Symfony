<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * NOT EXECUTED in this environment (see tests/Integration/README.md) -
 * requires the full Symfony framework + a real/test database.
 */
final class AuthControllerTest extends WebTestCase
{
    public function testRegisterCreatesAdministratorForNewOrganization(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'owner@neworg.test',
            'password' => 'SuperSecret123',
            'fullName' => 'Owner Person',
            'organizationSlug' => 'neworg',
        ]));

        self::assertResponseStatusCodeSame(201);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('ROLE_ADMINISTRATOR', $data['role']);
    }

    public function testRegisterWithDuplicateEmailReturns409(): void
    {
        $client = static::createClient();
        $payload = json_encode([
            'email' => 'dup@neworg.test',
            'password' => 'SuperSecret123',
            'fullName' => 'Dup Person',
            'organizationSlug' => 'neworg',
        ]);
        $client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: $payload);
        $client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: $payload);

        self::assertResponseStatusCodeSame(409);
    }

    public function testLoginReturnsJwtForValidCredentials(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'admin@acme-retail.test',
            'password' => 'ChangeMe123!',
        ]));

        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('token', json_decode($client->getResponse()->getContent(), true));
    }

    public function testLoginRateLimitedAfterTooManyAttempts(): void
    {
        $client = static::createClient();
        for ($i = 0; $i < 10; $i++) {
            $client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
                'email' => 'nobody@nowhere.test',
                'password' => 'wrong',
            ]));
        }
        self::assertSame(429, $client->getResponse()->getStatusCode());
    }
}
