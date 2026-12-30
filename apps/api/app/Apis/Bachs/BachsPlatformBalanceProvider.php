<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\BachsProtocolConstants;
use App\Dtos\Payments\ProviderBalance;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\PlatformBalanceProviderInterface;
use App\Types\Money;

final readonly class BachsPlatformBalanceProvider implements PlatformBalanceProviderInterface
{
    public function __construct(private BachsApiClient $client, private BachsAmountConverter $amounts) {}

    public function platformBalances(string $accountReference): array
    {
        $response = $this->client->sendGetRequest('/v1/balances');
        if (($response['account_id'] ?? null) !== $accountReference || ! is_array($response['balances'] ?? null)) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid platform balances');
        }
        $balances = [];
        foreach ($response['balances'] as $balance) {
            $currency = $balance['currency'] ?? null;
            if (! is_string($currency) || ! isset(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY[$currency])) {
                throw new PaymentProviderResponseInvalidException('bachs', 'unsupported balance currency');
            }
            if (isset($balances[$currency])) {
                throw new PaymentProviderResponseInvalidException('bachs', 'duplicate balance currency');
            }
            $balances[$currency] = new ProviderBalance(
                $this->money($balance['available_balance'] ?? null, $currency),
                $this->money($balance['pending_balance'] ?? null, $currency),
                $this->money($balance['reserve_balance'] ?? '0.00', $currency),
            );
        }

        return $balances;
    }

    private function money(mixed $value, string $currency): Money
    {
        if (is_string($value) && str_starts_with($value, '-')) {
            $absolute = $this->amounts->convertBachsAmountToMoney(substr($value, 1), $currency);

            return Money::fromMinorUnits(-$absolute->amountInMinorUnits, $currency);
        }

        return $this->amounts->convertBachsAmountToMoney($value, $currency);
    }
}
