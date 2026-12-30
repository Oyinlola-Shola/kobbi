<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\MarketplacePayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplacePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $payment = $this->resource;
        assert($payment instanceof MarketplacePayment);

        return ['id' => $payment->id, 'orderId' => $payment->order_id, 'status' => $payment->status->value,
            'redirectUrl' => $payment->redirect_url];
    }
}
