<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\RestrictionAction;
use App\Enums\RestrictionTarget;
use App\Services\Administration\Commands\ApplyPlatformRestrictionCommand;
use App\Validators\PlatformRestrictionRequest;
use Illuminate\Http\JsonResponse;

final class PlatformRestrictionController extends Controller
{
    public function user(PlatformRestrictionRequest $request, string $userId, ApplyPlatformRestrictionCommand $command): JsonResponse
    {
        return $this->apply($request, $command, RestrictionTarget::User, $userId);
    }

    public function store(PlatformRestrictionRequest $request, string $storeId, ApplyPlatformRestrictionCommand $command): JsonResponse
    {
        return $this->apply($request, $command, RestrictionTarget::Store, $storeId);
    }

    private function apply(PlatformRestrictionRequest $request, ApplyPlatformRestrictionCommand $command, RestrictionTarget $target, string $id): JsonResponse
    {
        return response()->json(['data' => $command->applyPlatformRestriction($request->authenticatedUser(), $target, $id,
            RestrictionAction::from($request->validated('action')), $request->validated('reason'),
            $request->validated('password'), $request->validated('code'))]);
    }
}
