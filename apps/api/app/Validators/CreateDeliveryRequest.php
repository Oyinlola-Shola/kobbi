<?php

declare(strict_types=1);

namespace App\Validators;

final class CreateDeliveryRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['orderId' => ['required', 'uuid'], 'carrier' => ['required', 'string', 'max:100'],
            'trackingNumber' => ['required', 'string', 'max:150'], 'storeId' => ['prohibited']];
    }
}
