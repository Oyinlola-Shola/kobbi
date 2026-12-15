<?php

declare(strict_types=1);

namespace App\Errors;

enum ApplicationErrorCode: string
{
    case EmailAddressAlreadyRegistered = 'EMAIL_ADDRESS_ALREADY_REGISTERED';
    case PaymentProviderNotConfigured = 'PAYMENT_PROVIDER_NOT_CONFIGURED';
    case PaymentProviderRequestFailed = 'PAYMENT_PROVIDER_REQUEST_FAILED';
    case PaymentProviderResponseInvalid = 'PAYMENT_PROVIDER_RESPONSE_INVALID';
    case PaymentProviderFundsNotYetSettled = 'PAYMENT_PROVIDER_FUNDS_NOT_YET_SETTLED';
    case MoneyCurrencyMismatch = 'MONEY_CURRENCY_MISMATCH';
    case UnsupportedCurrency = 'UNSUPPORTED_CURRENCY';
    case StoreAccountProvisioningUnresolved = 'STORE_ACCOUNT_PROVISIONING_UNRESOLVED';
    case StorePayoutScheduleNotManual = 'STORE_PAYOUT_SCHEDULE_NOT_MANUAL';
    case StoreAccountConfigurationUnsafe = 'STORE_ACCOUNT_CONFIGURATION_UNSAFE';
    case PlatformPermissionRequired = 'PLATFORM_PERMISSION_REQUIRED';
    case MediaStillAttached = 'MEDIA_STILL_ATTACHED';
}
