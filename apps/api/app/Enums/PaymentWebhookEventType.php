<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentWebhookEventType: string
{
    case CollectionSucceeded = 'collection.succeeded';
}
