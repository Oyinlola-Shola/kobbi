<?php

declare(strict_types=1);

namespace App\Enums;

enum PlatformPermission: string
{
    case UsersInspect = 'users.inspect';
    case UsersRestrict = 'users.restrict';
    case StoresRestrict = 'stores.restrict';
    case StoresInspect = 'stores.inspect';
    case StoreVerificationReview = 'stores.verification.review';
    case CatalogueManage = 'catalogue.manage';
    case ModerationManage = 'moderation.manage';
    case SupportReply = 'support.reply';
    case DisputesReview = 'disputes.review';
    case DisputesResolve = 'disputes.resolve';
    case AdvertisingReview = 'advertising.review';
    case RiskManage = 'risk.manage';
    case FinanceRead = 'finance.read';
    case AuditRead = 'audit.read';
}
