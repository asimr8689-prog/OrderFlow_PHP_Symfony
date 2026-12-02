<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** NOT EXECUTED in this environment - requires Messenger + Redis transport wired to the kernel. See README.md. */
final class MessengerHandlerTest extends KernelTestCase
{
    public function testOrderConfirmedMessageIsIdempotentOnRedelivery(): void
    {
        self::markTestSkipped('Requires full framework boot (Redis transport, Doctrine) - documented intent only.');
    }

    public function testStockReservationExpiredHandlerIsSafeOnDoubleDelivery(): void
    {
        self::markTestSkipped('Requires full framework boot - documented intent only.');
    }

    public function testFailedJobsRetryWithBackoffThenMoveToFailedTransport(): void
    {
        self::markTestSkipped('Requires full framework boot - documented intent only.');
    }
}
