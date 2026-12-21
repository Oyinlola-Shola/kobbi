<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Constants\CartPricingMessages;
use App\Interfaces\PublicCatalogueRepositoryInterface;
use App\Types\Money;
use Illuminate\Validation\ValidationException;

final readonly class PriceStoreCartsCommand
{
    public function __construct(private PublicCatalogueRepositoryInterface $catalogue)
    {
    }

    public function priceStoreCarts(array $lines): array
    {
        $products = $this->catalogue->findCartProducts(array_column($lines, 'productIdentifier'))->keyBy('id');
        $carts = [];
        foreach ($lines as $line) {
            $product = $products->get($line['productIdentifier']);
            if ($product === null) {
                throw ValidationException::withMessages(['lines' => CartPricingMessages::PRODUCT_UNAVAILABLE]);
            }
            $variant = $product->variants->sortBy('price_minor')->first();
            $quantity = (int) $line['quantity'];
            $inventory = $variant->inventoryItem;
            if ($quantity > $inventory->quantity_on_hand - $inventory->quantity_reserved) {
                throw ValidationException::withMessages(['lines' => CartPricingMessages::INSUFFICIENT_STOCK]);
            }
            if ($variant->price_minor > intdiv(PHP_INT_MAX, $quantity)) {
                throw ValidationException::withMessages(['lines' => CartPricingMessages::AMOUNT_TOO_LARGE]);
            }
            $total = Money::fromMinorUnits($variant->price_minor * $quantity, $variant->currency);
            $storeId = $product->store_id;
            $subtotal = $carts[$storeId]['subtotal'] ?? Money::zero($variant->currency);
            if ($subtotal->currencyCode !== $total->currencyCode) {
                throw ValidationException::withMessages(['lines' => CartPricingMessages::CURRENCY_MISMATCH]);
            }
            if ($subtotal->amountInMinorUnits > PHP_INT_MAX - $total->amountInMinorUnits) {
                throw ValidationException::withMessages(['lines' => CartPricingMessages::AMOUNT_TOO_LARGE]);
            }
            $carts[$storeId] ??= ['store' => $this->catalogue->getPublicStore($product->store->slug), 'lines' => [], 'itemCount' => 0];
            $carts[$storeId]['lines'][] = ['product' => $product, 'quantity' => $quantity, 'lineTotal' => $total];
            $carts[$storeId]['itemCount'] += $quantity;
            $carts[$storeId]['subtotal'] = $subtotal->add($total);
        }

        return array_values($carts);
    }
}
