<?php

namespace App\Tests\Unit;

use App\Service\IdempotencyService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * Uses Symfony's in-memory ArrayAdapter cache pool (no Redis required) to
 * exercise the real idempotency logic deterministically.
 */
final class IdempotencyServiceTest extends TestCase
{
    public function testCallbackRunsOnlyOnceForSameKey(): void
    {
        $service = new IdempotencyService(new ArrayAdapter());
        $calls = 0;
        $increment = function () use (&$calls) { $calls++; };

        $first = $service->once('job-1', $increment);
        $second = $service->once('job-1', $increment); // duplicate delivery

        self::assertTrue($first);
        self::assertFalse($second);
        self::assertSame(1, $calls);
    }

    public function testDifferentKeysRunIndependently(): void
    {
        $service = new IdempotencyService(new ArrayAdapter());
        $calls = 0;
        $increment = function () use (&$calls) { $calls++; };

        $service->once('job-a', $increment);
        $service->once('job-b', $increment);

        self::assertSame(2, $calls);
    }

    public function testMarkProcessedThenIsAlreadyProcessedReturnsTrue(): void
    {
        $service = new IdempotencyService(new ArrayAdapter());
        self::assertFalse($service->isAlreadyProcessed('x'));
        $service->markProcessed('x');
        self::assertTrue($service->isAlreadyProcessed('x'));
    }
}
