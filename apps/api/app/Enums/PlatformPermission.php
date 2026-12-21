<?php

declare(strict_types=1);

namespace App\Enums;

enum PlatformPermission: string
{
    case RiskManage = 'risk.manage';
    case DisputesView = 'disputes.view';
    case DisputesResolve = 'disputes.resolve';
    case ReviewsModerate = 'reviews.moderate';
    case AdvertisingModerate = 'advertising.moderate';
}
