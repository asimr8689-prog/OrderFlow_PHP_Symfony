<?php

namespace App\Tests\Unit;

use App\Service\IdGenerator;
use PHPUnit\Framework\TestCase;

final class IdGeneratorTest extends TestCase
{
    public function testOrderNumberFormat(): void
    {
        $generator = new IdGenerator();
        $number = $generator->generateOrderNumber(new \DateTimeImmutable('2026-12-01'), 42);
        self::assertSame('ORD-20261201-000042', $number);
    }

    public function testTrackingReferenceFormat(): void
    {
        $generator = new IdGenerator();
        $ref = $generator->generateTrackingReference('FedEx', 7);
        self::assertStringStartsWith('FED', $ref);
        self::assertSame(13, strlen($ref));
    }

    public function testIdempotencyKeyIsDeterministic(): void
    {
        $generator = new IdGenerator();
        $key1 = $generator->generateIdempotencyKey('ORD-1', 'salt');
        $key2 = $generator->generateIdempotencyKey('ORD-1', 'salt');
        self::assertSame($key1, $key2);
        self::assertSame(64, strlen($key1));
    }
}
