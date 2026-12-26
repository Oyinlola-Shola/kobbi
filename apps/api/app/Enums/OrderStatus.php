<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case ReceiptConfirmed = 'receipt_confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Disputed = 'disputed';
    case Refunded = 'refunded';
}
