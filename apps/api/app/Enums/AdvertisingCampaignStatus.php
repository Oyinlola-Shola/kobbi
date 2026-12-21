<?php

declare(strict_types=1);

namespace App\Enums;

enum AdvertisingCampaignStatus: string
{
    case Draft = 'draft';
    case Configured = 'configured';
    case AwaitingPayment = 'awaiting_payment';
    case PendingModeration = 'pending_moderation';
    case Approved = 'approved';
    case Active = 'active';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Exhausted = 'exhausted';
}
