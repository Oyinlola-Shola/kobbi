<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Interfaces\StoreSellingEligibilityInterface;
use App\Models\Cart;
use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingOption;
use App\Models\Store;
use App\Models\User;
use App\Models\UserAddress;

trait CheckoutFixtures
{
    private function enableEligibility(): void
    {
        $this->app->instance(StoreSellingEligibilityInterface::class, new class implements StoreSellingEligibilityInterface {
            public function canSell(string $storeId): bool
            {
                return true;
            }
        });
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $product = Product::query()->create(['store_id' => $store->id, 'name' => 'Lamp', 'slug' => 'lamp', 'description' => 'Lamp', 'status' => 'published']);
        $variant = ProductVariant::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active']);
        InventoryItem::query()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 0]);
        $image = MediaFile::query()->create(['user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/lamp', 'visibility' => 'public',
            'mime_type' => 'image/webp', 'expected_size' => 600, 'actual_size' => 600, 'status' => 'uploaded',
            'expires_at' => now()->addHour(), 'uploaded_at' => now()]);
        ProductImage::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0]);
        $cart = Cart::query()->create(['user_id' => $buyer->id, 'store_id' => $store->id]);
        $cart->items()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity' => 2,
            'price_at_add_minor' => 1200, 'currency_at_add' => 'NGN']);
        $address = UserAddress::query()->create(['user_id' => $buyer->id, 'recipient_name' => 'Buyer', 'phone_number' => '123456789',
            'address_line_1' => 'One street', 'city' => 'Lagos', 'region' => 'Lagos', 'country_code' => 'NG']);
        $option = ShippingOption::query()->create(['store_id' => $store->id, 'name' => 'Delivery', 'country_code' => 'NG',
            'price_minor' => 200, 'currency' => 'NGN', 'active' => true]);

        return [$buyer, $other, $store, $cart, $address, $option, $variant];
    }
}
