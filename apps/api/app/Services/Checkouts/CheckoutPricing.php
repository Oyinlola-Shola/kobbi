<?php

declare(strict_types=1);

namespace App\Services\Checkouts;

use App\Errors\RequestConflictException;
use App\Models\Cart;
use App\Models\ShippingOption;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final class CheckoutPricing
{
    public function calculate(Cart $cart, Collection $variants, ShippingOption $shipping): array
    {
        if ($cart->items->isEmpty() || $variants->count() !== $cart->items->count()) {
            throw new RequestConflictException();
        }
        $subtotal = 0;
        foreach ($cart->items as $item) {
            $variant = $variants->get($item->product_variant_id);
            if ($variant->currency !== $shipping->currency || $variant->price_minor <= 0
                || $variant->price_minor > intdiv(PHP_INT_MAX - $subtotal, $item->quantity)) {
                throw new RequestConflictException();
            }
            $subtotal += $variant->price_minor * $item->quantity;
        }
        if ($shipping->price_minor > PHP_INT_MAX - $subtotal) {
            throw new RequestConflictException();
        }
        $total = $subtotal + $shipping->price_minor;
        return ['subtotal_minor' => $subtotal, 'shipping_minor' => $shipping->price_minor,
            'commission_minor' => 0, 'commission_basis_points' => 0,
            'total_minor' => $total, 'currency' => $shipping->currency];
    }
}
