<?php

namespace App\Enum;

enum StockMovementType: string
{
    case RECEIPT = 'receipt';
    case RESERVATION = 'reservation';
    case RESERVATION_RELEASE = 'reservation_release';
    case SALE_DEDUCTION = 'sale_deduction';
    case ADJUSTMENT_INCREASE = 'adjustment_increase';
    case ADJUSTMENT_DECREASE = 'adjustment_decrease';
    case TRANSFER_OUT = 'transfer_out';
    case TRANSFER_IN = 'transfer_in';
    case RETURN_RESTOCK = 'return_restock';
}
