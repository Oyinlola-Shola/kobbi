<?php

declare(strict_types=1);

namespace App\Enums;

enum PlatformPermission: string
{
    case UsersInspect = 'users.inspect';
    case StoresInspect = 'stores.inspect';
    case StoreVerificationReview = 'stores.verification.review';
    case CatalogueManage = 'catalogue.manage';
    case ModerationManage = 'moderation.manage';
    case SupportReply = 'support.reply';
    case DisputesReview = 'disputes.review';
    case FinanceRead = 'finance.read';
    case AuditRead = 'audit.read';
}
