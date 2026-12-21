<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Resources\UserNotificationResource;
use App\Services\Notifications\Commands\MarkUserNotificationReadCommand;
use App\Services\Notifications\Queries\GetUserNotificationsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class UserNotificationController extends Controller
{
    public function index(OwnAccountRequest $request, GetUserNotificationsQuery $query): JsonResponse
    {
        return UserNotificationResource::collection($query->getUserNotifications($request->authenticatedUser()->id))
            ->response()->header('Cache-Control', 'no-store');
    }

    public function update(OwnAccountRequest $request, string $notification, MarkUserNotificationReadCommand $command): JsonResponse
    {
        $command->markUserNotificationRead($request->authenticatedUser()->id, $notification);

        return response()->json(null, 204);
    }
}
