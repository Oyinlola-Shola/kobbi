<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Services\RiskManagement\Commands\UpdateOrderRiskHoldCommand;
use App\Validators\RiskHoldRequest;
use Illuminate\Http\JsonResponse;

final class OrderRiskHoldController extends Controller
{
    public function place(RiskHoldRequest $request, string $orderId, UpdateOrderRiskHoldCommand $command): JsonResponse
    {
        return $this->update($request, $orderId, false, $command);
    }

    public function release(RiskHoldRequest $request, string $orderId, UpdateOrderRiskHoldCommand $command): JsonResponse
    {
        return $this->update($request, $orderId, true, $command);
    }

    private function update(RiskHoldRequest $request, string $orderId, bool $release, UpdateOrderRiskHoldCommand $command): JsonResponse
    {
        $id = $command->updateOrderRiskHold($request->authenticatedUser(), $orderId, $release,
            $request->validated('reason'), $request->validated('password'), $request->validated('code'));

        return response()->json(['data' => ['id' => $id, 'active' => ! $release]]);
    }
}
