<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\PlatformPermission;
use App\Services\Administration\Commands\DismissOrderDisputeCommand;
use App\Services\Refunds\Commands\RequestDisputeRefundCommand;
use App\Validators\DisputeDismissalRequest;
use App\Services\Administration\Queries\GetAdministrativeDisputeQuery;
use App\Services\Administration\Queries\GetAdministrativeDisputesQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class AdminDisputeController extends Controller
{
    public function refund(DisputeDismissalRequest $request, string $dispute, RequestDisputeRefundCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::DisputesResolve);

        return response()->json(['data' => $command->requestDisputeRefund($dispute,
            $request->authenticatedUser()->id, $request->validated('reason'))], 202)->header('Cache-Control', 'no-store');
    }

    public function dismiss(DisputeDismissalRequest $request, string $dispute, DismissOrderDisputeCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::DisputesResolve);

        return response()->json(['data' => $command->dismissOrderDispute($dispute,
            $request->authenticatedUser()->id, $request->validated('reason'))])->header('Cache-Control', 'no-store');
    }

    public function index(OwnAccountRequest $request, GetAdministrativeDisputesQuery $query): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::DisputesView);

        return response()->json($query->getAdministrativeDisputes())->header('Cache-Control', 'no-store');
    }

    public function show(OwnAccountRequest $request, string $dispute, GetAdministrativeDisputeQuery $query): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::DisputesView);

        return response()->json(['data' => $query->getAdministrativeDispute($dispute)])->header('Cache-Control', 'no-store');
    }
}
