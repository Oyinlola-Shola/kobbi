<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\StoreVerification\Commands\StartSellerOnboardingCommand;
use App\Services\StoreVerification\Queries\GetSellerVerificationQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\SellerOnboardingRequest;
use Illuminate\Http\JsonResponse;

final class SellerVerificationController extends Controller
{
    public function show(OwnAccountRequest $request, string $storeId, GetSellerVerificationQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getSellerVerification($storeId, $request->authenticatedUser())])
            ->header('Cache-Control', 'no-store');
    }

    public function store(SellerOnboardingRequest $request, string $storeId, StartSellerOnboardingCommand $command): JsonResponse
    {
        $link = $command->startSellerOnboarding($storeId, $request->authenticatedUser(), $request->validated('country'));

        return response()->json(['data' => [
            'onboardingUrl' => $link->onboardingUrl,
            'expiresAt' => $link->expiresAt?->format(DATE_ATOM),
        ]])->header('Cache-Control', 'no-store');
    }
}
