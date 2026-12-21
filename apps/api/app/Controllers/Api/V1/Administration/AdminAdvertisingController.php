<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\PlatformPermission;
use App\Services\AdCampaigns\Commands\ModerateAdvertisingCampaignCommand;
use App\Validators\AdvertisingModerationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class AdminAdvertisingController extends Controller
{
    public function moderate(AdvertisingModerationRequest $request, string $campaign, ModerateAdvertisingCampaignCommand $command): JsonResponse
    {
        Gate::authorize('platform-permission', PlatformPermission::AdvertisingModerate);
        $data = $request->validated();

        return response()->json(['data' => $command->moderateAdvertisingCampaign($campaign,
            $request->authenticatedUser()->id, (bool) $data['approved'], $data['reason'])]);
    }
}
