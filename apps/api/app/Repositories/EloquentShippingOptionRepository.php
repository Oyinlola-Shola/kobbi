<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StorePermission;
use App\Interfaces\ShippingOptionRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\Cart;
use App\Models\ShippingOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class EloquentShippingOptionRepository implements ShippingOptionRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function listForStore(User $user, string $storeId): Collection
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::ShippingManage);

        return ShippingOption::query()->where('store_id', $storeId)->orderBy('name')->get();
    }

    public function save(User $user, string $storeId, ?string $optionId, array $attributes): ShippingOption
    {
        return DB::transaction(function () use ($user, $storeId, $optionId, $attributes): ShippingOption {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::ShippingManage, true);
            $option = $optionId === null ? new ShippingOption() : ShippingOption::query()
                ->where('store_id', $storeId)->whereKey($optionId)->firstOrFail();
            $option->fill(['store_id' => $storeId, ...$attributes])->save();

            return $option;
        });
    }

    public function availableForCart(User $user, string $storeId): Collection
    {
        Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)->firstOrFail();

        return ShippingOption::query()->where('store_id', $storeId)->where('active', true)->orderBy('name')->get();
    }
}
