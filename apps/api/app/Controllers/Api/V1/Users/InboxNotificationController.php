<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Notifications\Commands\ReadInboxNotificationCommand;
use App\Services\Notifications\Queries\ListInboxNotificationsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class InboxNotificationController extends Controller
{
    public function index(OwnAccountRequest $request, ListInboxNotificationsQuery $query): JsonResponse
    {
        $notifications = $query->listInboxNotifications($request->authenticatedUser(), $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => $notifications->items(), 'nextCursor' => $notifications->nextCursor()?->encode()]);
    }

    public function read(OwnAccountRequest $request, string $notificationId, ReadInboxNotificationCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->readInboxNotification($request->authenticatedUser(), $notificationId)]);
    }
}
