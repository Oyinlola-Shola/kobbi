<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Types\Money;

interface StoreBillingProviderInterface
{
    public function initializePlatformPayment(string $reference, Money $amount, string $email, string $success, string $cancel): PaymentInitializationResult;

    public function verifyPlatformPayment(string $checkout, string $reference, Money $amount): ?VerifiedPaymentTransaction;
}
