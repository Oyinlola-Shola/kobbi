<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\MarketplaceOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplaceOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $order = $this->resource;
        assert($order instanceof MarketplaceOrder);

        return ['id' => $order->id, 'storeId' => $order->store_id, 'status' => $order->status->value,
            'currency' => $order->currency, 'subtotalMinor' => $order->subtotal_minor, 'shippingMinor' => $order->shipping_minor,
            'commissionMinor' => $order->commission_minor, 'totalMinor' => $order->total_minor,
            'shippingName' => $order->shipping_name, 'address' => $order->address_snapshot, 'expiresAt' => $order->expires_at,
            'createdAt' => $order->created_at, 'items' => $order->items->map(fn ($item) => [
                'productId' => $item->product_id, 'variantId' => $item->variant_id, 'productName' => $item->product_name,
                'variantName' => $item->variant_name, 'sku' => $item->sku, 'quantity' => $item->quantity,
                'unitPrice' => ['amountMinor' => $item->unit_price_minor, 'currency' => $item->currency],
            ])->values()];
    }
}
