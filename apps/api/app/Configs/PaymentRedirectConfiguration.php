<?php

declare(strict_types=1);

namespace App\Configs;

use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderNotConfiguredException;
use Illuminate\Contracts\Config\Repository;

final readonly class PaymentRedirectConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function url(string $kind): string
    {
        $value = $this->configuration->get('payments.checkout_'.$kind.'_url');
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false || parse_url($value, PHP_URL_SCHEME) !== 'https') {
            throw new PaymentProviderNotConfiguredException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'CHECKOUT_REDIRECT_URL');
        }

        return $value;
    }
}
