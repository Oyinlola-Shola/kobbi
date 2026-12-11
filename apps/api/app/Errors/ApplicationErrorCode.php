<?php

declare(strict_types=1);

namespace App\Errors;

enum ApplicationErrorCode: string
{
    case EmailAddressAlreadyRegistered = 'EMAIL_ADDRESS_ALREADY_REGISTERED';
    case PaymentProviderNotConfigured = 'PAYMENT_PROVIDER_NOT_CONFIGURED';
    case MoneyCurrencyMismatch = 'MONEY_CURRENCY_MISMATCH';
}
