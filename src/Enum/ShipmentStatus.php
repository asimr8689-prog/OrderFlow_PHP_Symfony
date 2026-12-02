<?php

namespace App\Enum;

enum ShipmentStatus: string
{
    case PENDING = 'pending';
    case LABEL_CREATED = 'label_created';
    case IN_TRANSIT = 'in_transit';
    case OUT_FOR_DELIVERY = 'out_for_delivery';
    case DELIVERED = 'delivered';
    case FAILED = 'failed';

    /** @return ShipmentStatus[] */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::LABEL_CREATED, self::FAILED],
            self::LABEL_CREATED => [self::IN_TRANSIT, self::FAILED],
            self::IN_TRANSIT => [self::OUT_FOR_DELIVERY, self::FAILED],
            self::OUT_FOR_DELIVERY => [self::DELIVERED, self::FAILED],
            self::DELIVERED => [],
            self::FAILED => [],
        };
    }
}
