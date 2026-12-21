<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerTransactionType: string
{
    case BuyerPaymentVerified = 'buyer_payment_verified';
    case ProcessingFeeRecorded = 'processing_fee_recorded';
    case ProcessingFeeAdvanced = 'processing_fee_advanced';
    case ProcessingFeeRecovered = 'processing_fee_recovered';
    case EscrowReleased = 'escrow_released';
    case CommissionReturned = 'commission_returned';
    case RefundRecorded = 'refund_recorded';
    case RefundPaid = 'refund_paid';
    case DisputeHeld = 'dispute_held';
    case DisputeReleased = 'dispute_released';
    case WithdrawalRequested = 'withdrawal_requested';
    case WithdrawalFeeReserveReleased = 'withdrawal_fee_reserve_released';
    case WithdrawalCompleted = 'withdrawal_completed';
    case WithdrawalReversed = 'withdrawal_reversed';
    case CampaignFunded = 'campaign_funded';
    case CampaignBudgetReturned = 'campaign_budget_returned';
    case CampaignBilled = 'campaign_billed';
}
