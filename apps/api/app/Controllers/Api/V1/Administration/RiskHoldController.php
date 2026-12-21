<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\PlatformPermission;
use App\Services\RiskManagement\Commands\ClearRiskHoldCommand;
use App\Services\RiskManagement\Commands\PlaceRiskHoldCommand;
use App\Validators\RiskHoldRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class RiskHoldController extends Controller
{
    public function store(RiskHoldRequest $request, string $store, PlaceRiskHoldCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::RiskManage);
        $data = $request->validated();

        return response()->json(['data' => $command->placeRiskHold($store, $data['orderId'] ?? null,
            $request->authenticatedUser()->id, $data['reason'])], 201)->header('Cache-Control', 'no-store');
    }

    public function clear(RiskHoldRequest $request, string $store, string $hold, ClearRiskHoldCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::RiskManage);

        return response()->json(['data' => $command->clearRiskHold($store, $hold,
            $request->authenticatedUser()->id, $request->validated('reason'))])->header('Cache-Control', 'no-store');
    }
}
