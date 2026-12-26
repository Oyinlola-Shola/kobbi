<?php

declare(strict_types=1);

namespace App\Services\Checkouts\Commands;

use App\Configs\CommerceConfiguration;
use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\CheckoutRepositoryInterface;
use App\Interfaces\StoreSellingEligibilityInterface;
use App\Models\MarketplaceOrder;
use App\Models\User;
use App\Services\Checkouts\CheckoutPricing;
use App\Services\Inventory\Commands\ReserveStockForOrderCommand;
use App\Types\CheckoutSelection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class CreateCheckoutCommand
{
    public function __construct(private CheckoutRepositoryInterface $repository, private StoreSellingEligibilityInterface $eligibility,
        private CommerceConfiguration $configuration, private CheckoutPricing $pricing, private ReserveStockForOrderCommand $reserve) {}

    public function createCheckout(User $buyer, CheckoutSelection $selection): MarketplaceOrder
    {
        $key = hash('sha256', $selection->idempotencyKey);
        $fingerprint = hash('sha256', json_encode([$selection->cartId, $selection->addressId, $selection->deliveryOptionId], JSON_THROW_ON_ERROR));

        return $this->repository->transaction(function () use ($buyer, $selection, $key, $fingerprint): MarketplaceOrder {
            $this->repository->lockBuyer($buyer);
            $existing = $this->repository->findByKey($buyer, $key);
            if ($existing !== null) {
                if (! hash_equals($existing->fingerprint, $fingerprint)) {
                    throw new RequestConflictException();
                }

                return $existing->load('items');
            }
            $cart = $this->repository->lockCart($buyer, $selection->cartId);
            if (! $this->eligibility->canSell($cart->store_id) || ($basisPoints = $this->configuration->commissionBasisPoints()) === null) {
                throw new RequestConflictException();
            }
            $address = $this->repository->address($buyer, $selection->addressId);
            $shipping = $this->repository->shippingOption($cart->store_id, $selection->deliveryOptionId);
            if ($shipping->country_code !== $address->country_code) {
                throw ValidationException::withMessages(['deliveryOptionId' => 'Delivery is unavailable for this address.']);
            }
            $variants = $this->repository->eligibleVariants($cart->store_id, $cart->items->pluck('product_variant_id')->all());
            $amounts = $this->pricing->calculate($cart, $variants, $shipping, $basisPoints);
            $expires = now()->addMinutes($this->configuration->unpaidOrderMinutes());
            $order = $this->repository->createOrder([...$amounts, 'store_id' => $cart->store_id, 'buyer_user_id' => $buyer->id,
                'cart_id' => $cart->id, 'shipping_option_id' => $shipping->id, 'shipping_name' => $shipping->name,
                'idempotency_key' => $key, 'fingerprint' => $fingerprint, 'status' => OrderStatus::AwaitingPayment,
                'address_snapshot' => $address->only(['recipient_name', 'phone_number', 'address_line_1', 'address_line_2',
                    'city', 'region', 'postal_code', 'country_code']), 'expires_at' => $expires]);
            foreach ($cart->items as $item) {
                $variant = $variants->get($item->product_variant_id);
                $reservation = $this->reserve->reserveStockForOrder($cart->store_id, $variant->id,
                    'order:'.$order->id.':'.$variant->id, $item->quantity, $expires->toIso8601String());
                $this->repository->createItem(['order_id' => $order->id, 'store_id' => $cart->store_id,
                    'product_id' => $variant->product_id, 'variant_id' => $variant->id, 'reservation_id' => $reservation->id,
                    'product_name' => $variant->product->name, 'variant_name' => $variant->name, 'sku' => $variant->sku,
                    'unit_price_minor' => $variant->price_minor, 'quantity' => $item->quantity, 'currency' => $variant->currency]);
            }
            $this->repository->recordEvent($order->id, $buyer->id, OrderStatus::AwaitingPayment->value);
            $this->repository->clearCart($cart);

            return $order->load('items');
        });
    }
}
