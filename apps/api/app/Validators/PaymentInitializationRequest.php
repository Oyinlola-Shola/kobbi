<?php

declare(strict_types=1);

namespace App\Validators;

final class PaymentInitializationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['orderId' => ['required', 'uuid'], 'amount' => ['prohibited'], 'storeId' => ['prohibited']];
    }
}
