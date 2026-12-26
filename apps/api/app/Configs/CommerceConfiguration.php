<?php

declare(strict_types=1);

namespace App\Configs;

use App\Constants\MoneyConstants;
use Illuminate\Contracts\Config\Repository;

final readonly class CommerceConfiguration
{
    public function __construct(private Repository $configuration, private WithdrawalConfiguration $withdrawals) {}

    public function paymentCollectionEnabled(): bool
    {
        $enabled = $this->configuration->get('kobbi.commerce.payment_collection_enabled') === true;
        foreach (['providers.bachs.secret_key', 'providers.bachs.webhook_secret', 'checkout_success_url', 'checkout_cancel_url'] as $key) {
            $value = $this->configuration->get('payments.'.$key);
            if (! is_string($value) || $value === '') {
                return false;
            }
        }

        return $enabled;
    }

    public function financialWorkflowsVerified(): bool
    {
        $platform = $this->configuration->get('payments.providers.bachs.platform_account_reference');

        return $this->configuration->get('kobbi.commerce.financial_workflows_verified') === true
            && is_string($platform) && $platform !== ''
            && $this->withdrawals->enabled();
    }

    public function virtualAccountsEnabled(): bool
    {
        return $this->configuration->get('kobbi.commerce.virtual_accounts_enabled') === true;
    }

    public function commissionBasisPoints(): ?int
    {
        $value = $this->configuration->get('kobbi.commerce.commission_basis_points');

        return is_int($value) && $value >= 0 && $value < MoneyConstants::BASIS_POINTS_IN_ONE_HUNDRED_PERCENT ? $value : null;
    }

    public function unpaidOrderMinutes(): int
    {
        return max(1, (int) $this->configuration->get('kobbi.commerce.unpaid_order_minutes'));
    }
}
