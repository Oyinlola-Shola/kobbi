<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\DeliveryAction;
use Illuminate\Validation\Rule;

final class OrderDeliveryRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['orderId' => ['required', 'uuid'], 'action' => ['required', Rule::enum(DeliveryAction::class)],
            'trackingReference' => ['nullable', 'string', 'max:120']];
    }
}
