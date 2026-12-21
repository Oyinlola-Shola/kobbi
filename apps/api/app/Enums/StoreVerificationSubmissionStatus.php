<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreVerificationSubmissionStatus: string
{
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isReviewDecision(): bool
    {
        return in_array($this, [self::Approved, self::Rejected], true);
    }
}
