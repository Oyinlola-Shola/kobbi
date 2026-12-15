<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Enums\CollectionStatus;
use App\Errors\ValidationErrorMessage;
use App\Enums\ProductStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\CollectionRepositoryInterface;
use App\Models\Collection;
use App\Models\CollectionProduct;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Collections\Dtos\StoreCollectionData;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EloquentCollectionRepository implements CollectionRepositoryInterface
{
    public function listStoreCollections(User $user, string $storeId): EloquentCollection
    {
        $this->findOwnedStore($user, $storeId);
        return Collection::query()->where('store_id', $storeId)->with('products')->orderBy('name')->get();
    }

    public function createStoreCollection(User $user, string $storeId, StoreCollectionData $data): Collection
    {
        return DB::transaction(function () use ($user, $storeId, $data): Collection {
            $store = $this->findOwnedStore($user, $storeId, true);
            $this->validateProducts($storeId, $data->productIds);
            $collection = Collection::query()->create([
                'store_id' => $store->id, 'name' => $data->name,
                'slug' => $this->uniqueSlug($storeId, $data->name),
                'description' => $data->description, 'status' => CollectionStatus::Draft,
            ]);
            $this->replaceProducts($storeId, $collection->id, $data->productIds);
            return $collection->load('products');
        });
    }

    public function updateStoreCollection(User $user, string $storeId, string $collectionId, StoreCollectionData $data): Collection
    {
        return DB::transaction(function () use ($user, $storeId, $collectionId, $data): Collection {
            $this->findOwnedStore($user, $storeId, true);
            $collection = Collection::query()->whereKey($collectionId)->where('store_id', $storeId)
                ->where('status', CollectionStatus::Draft->value)->lockForUpdate()->firstOrFail();
            $this->validateProducts($storeId, $data->productIds);
            $collection->forceFill([
                'name' => $data->name, 'slug' => $this->uniqueSlug($storeId, $data->name, $collection->id),
                'description' => $data->description,
            ])->save();
            CollectionProduct::query()->where('store_id', $storeId)->where('collection_id', $collection->id)->delete();
            $this->replaceProducts($storeId, $collection->id, $data->productIds);
            return $collection->refresh()->load('products');
        });
    }

    public function changeStoreCollectionStatus(User $user, string $storeId, string $collectionId, CollectionStatus $status): Collection
    {
        return DB::transaction(function () use ($user, $storeId, $collectionId, $status): Collection {
            $store = $this->findOwnedStore($user, $storeId, true);
            $collection = Collection::query()->whereKey($collectionId)->where('store_id', $store->id)
                ->lockForUpdate()->firstOrFail();
            if ($collection->status === $status) {
                return $collection->load('products');
            }
            if ($status === CollectionStatus::Published) {
                $publishedProductCount = $collection->products()
                    ->where('products.status', ProductStatus::Published->value)->count();
                if ($publishedProductCount === 0 || $publishedProductCount !== $collection->products()->count()) {
                    throw ValidationException::withMessages(['products' => ValidationErrorMessage::A_COLLECTION_REQUIRES_AT_LEAST_ONE_PUBLISHED_PRODUCT]);
                }
            }
            if ($status === CollectionStatus::Draft && $collection->status !== CollectionStatus::Published) {
                throw ValidationException::withMessages(['status' => ValidationErrorMessage::ONLY_PUBLISHED_COLLECTIONS_CAN_BE_UNPUBLISHED]);
            }
            $collection->forceFill(['status' => $status])->save();
            return $collection->refresh()->load('products');
        });
    }

    private function findOwnedStore(User $user, string $storeId, bool $lock = false): Store
    {
        $query = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($membership) => $membership
            ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
            ->where('status', StoreMemberStatus::Active->value));
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->firstOrFail();
    }

    private function validateProducts(string $storeId, array $productIds): void
    {
        $count = Product::query()->where('store_id', $storeId)->whereIn('id', $productIds)
            ->where('status', '!=', ProductStatus::Archived->value)->count();
        if ($count !== count(array_unique($productIds))) {
            throw ValidationException::withMessages(['productIds' => ValidationErrorMessage::COLLECTIONS_CAN_ONLY_INCLUDE_NON_ARCHIVED_PRODUCTS_FROM_THIS_STORE]);
        }
    }

    private function replaceProducts(string $storeId, string $collectionId, array $productIds): void
    {
        foreach ($productIds as $sortOrder => $productId) {
            CollectionProduct::query()->create([
                'store_id' => $storeId, 'collection_id' => $collectionId,
                'product_id' => $productId, 'sort_order' => $sortOrder,
            ]);
        }
    }

    private function uniqueSlug(string $storeId, string $name, ?string $exceptCollectionId = null): string
    {
        $base = Str::slug($name) ?: 'collection';
        $slug = $base;
        for ($suffix = 2; Collection::query()->where('store_id', $storeId)->where('slug', $slug)
            ->when($exceptCollectionId !== null, fn ($query) => $query->where('id', '!=', $exceptCollectionId))->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }
        return $slug;
    }
}
