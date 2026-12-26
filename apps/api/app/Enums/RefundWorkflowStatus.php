<?php

declare(strict_types=1);

namespace App\Enums;

enum RefundWorkflowStatus: string
{
    case FundingReady = 'funding_ready';
    case FundingSubmitted = 'funding_submitted';
    case RefundReady = 'refund_ready';
    case RefundSubmitted = 'refund_submitted';
    case Completed = 'completed';
    case Review = 'review';
}
