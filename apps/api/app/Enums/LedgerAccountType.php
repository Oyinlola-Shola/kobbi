<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerAccountType: string
{
    case ProviderClearing = 'provider_clearing';
    case StoreLocked = 'store_locked';
    case StoreWithdrawable = 'store_withdrawable';
    case StoreWithdrawalPending = 'store_withdrawal_pending';
    case PlatformCommission = 'platform_commission';
    case StoreProcessingFees = 'store_processing_fees';
    case PlatformProcessingFees = 'platform_processing_fees';
    case PlatformFeeAdvances = 'platform_fee_advances';
    case BuyerRefundPayable = 'buyer_refund_payable';
    case DisputeHold = 'dispute_hold';
    case AdvertisingPrepaid = 'advertising_prepaid';
    case PlatformBillingClearing = 'platform_billing_clearing';
    case PlatformStoreBillingRevenue = 'platform_store_billing_revenue';
    case PlatformAdvertisingRevenue = 'platform_advertising_revenue';
    case ManualAdjustment = 'manual_adjustment';

    public function requiresNonNegativeBalance(): bool
    {
        return in_array($this, [self::StoreLocked, self::StoreWithdrawable, self::StoreWithdrawalPending,
            self::DisputeHold, self::AdvertisingPrepaid], true);
    }

    public function belongsToStore(): bool
    {
        return in_array($this, [self::ProviderClearing, self::StoreLocked, self::StoreWithdrawable,
            self::StoreWithdrawalPending, self::StoreProcessingFees, self::DisputeHold, self::AdvertisingPrepaid], true);
    }
}
