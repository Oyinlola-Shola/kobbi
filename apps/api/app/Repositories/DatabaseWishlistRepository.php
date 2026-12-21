<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\WishlistRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseWishlistRepository implements WishlistRepositoryInterface
{
    public function getUserWishlist(string $userId): LengthAwarePaginator
    {
        return DB::table('wishlists')->join('products', 'products.id', '=', 'wishlists.product_id')
            ->join('stores', 'stores.id', '=', 'products.store_id')
            ->where('wishlists.user_id', $userId)->where('products.status', ProductStatus::Published->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->orderByDesc('wishlists.created_at')->orderByDesc('wishlists.id')
            ->select('products.id', 'products.name', 'products.slug', 'stores.slug as store_slug')
            ->paginate(25);
    }

    public function addUserWishlistProduct(string $userId, string $productId): void
    {
        DB::transaction(function () use ($userId, $productId): void {
            DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
                ->where('products.id', $productId)->where('products.status', ProductStatus::Published->value)
                ->where('stores.publication_status', StorePublicationStatus::Published->value)
                ->select('products.id')->lockForUpdate()->firstOrFail();
            DB::table('wishlists')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'user_id' => $userId, 'product_id' => $productId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function removeUserWishlistProduct(string $userId, string $productId): void
    {
        DB::table('wishlists')->where('user_id', $userId)->where('product_id', $productId)->delete();
    }
}
