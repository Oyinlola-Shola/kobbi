<?php

declare(strict_types=1);

namespace App\Services\Checkouts;

use App\Constants\MoneyConstants;
use App\Errors\RequestConflictException;
use App\Models\Cart;
use App\Models\ShippingOption;
use App\Types\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final class CheckoutPricing
{
    public function calculate(Cart $cart, Collection $variants, ShippingOption $shipping, int $basisPoints): array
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
        $divisor = MoneyConstants::BASIS_POINTS_IN_ONE_HUNDRED_PERCENT;
        $commission = intdiv($total, $divisor) * $basisPoints
            + intdiv(($total % $divisor) * $basisPoints + intdiv($divisor, 2), $divisor);

        return ['subtotal_minor' => $subtotal, 'shipping_minor' => $shipping->price_minor,
            'commission_minor' => $commission, 'commission_basis_points' => $basisPoints,
            'total_minor' => $total, 'currency' => $shipping->currency];
    }
}
