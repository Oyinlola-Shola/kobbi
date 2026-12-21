<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StoreColorTheme;
use App\Enums\StoreThemeTemplate;
use App\Models\Store;
use App\Services\StoreSettings\Commands\UpdateStoreAppearanceCommand;
use App\Services\StoreSettings\Queries\GetStoreAppearanceQuery;
use App\Validators\StoreAppearanceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreAppearanceController extends Controller
{
    public function show(Store $storeSlug, GetStoreAppearanceQuery $query): JsonResponse
    {
        Gate::authorize('manageAppearance', $storeSlug);

        return response()->json(['data' => $query->getStoreAppearance($storeSlug->id)]);
    }

    public function update(
        StoreAppearanceRequest $request,
        Store $storeSlug,
        UpdateStoreAppearanceCommand $command,
    ): JsonResponse {
        Gate::authorize('manageAppearance', $storeSlug);
        $data = $request->validated();

        return response()->json(['data' => $command->updateStoreAppearance(
            $storeSlug->id,
            StoreThemeTemplate::from($data['themeTemplate']),
            StoreColorTheme::from($data['colorTheme']),
        )]);
    }
}
