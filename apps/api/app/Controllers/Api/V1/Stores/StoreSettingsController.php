<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Stores\Queries\GetStoreSettingsQuery;
use App\Services\Stores\Commands\UpdateStoreSettingsCommand;

final class StoreSettingsController
{
    public function show(Request $request, GetStoreSettingsQuery $query): JsonResponse
    {
        $settings = $query->getStoreSettings($request->user());
        return response()->json(['data' => $settings]);
    }

    public function update(Request $request, UpdateStoreSettingsCommand $command): JsonResponse
    {
        $command->updateStoreSettings($request->user(), $request->all());
        return response()->json(['message' => 'Store settings updated']);
    }
}
