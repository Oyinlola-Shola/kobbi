<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Resources\StoreResource;
use App\Services\StoreSettings\Commands\UpdateStoreSettingsCommand;
use App\Services\StoreSettings\Queries\GetStoreSettingsQuery;
use App\Validators\UpdateStoreSettingsRequest;
use Illuminate\Support\Facades\Gate;

final class StoreSettingsController extends Controller
{
    public function show(Store $store, GetStoreSettingsQuery $query): StoreResource
    {
        Gate::authorize('hasPermission', [$store, StorePermission::SettingsManage]);

        return new StoreResource($query->getStoreSettings($store->id));
    }

    public function update(
        UpdateStoreSettingsRequest $request,
        Store $store,
        UpdateStoreSettingsCommand $command,
    ): StoreResource {
        Gate::authorize('hasPermission', [$store, StorePermission::SettingsManage]);

        return new StoreResource($command->updateStoreSettings($store->id, $request->validated()));
    }
}
