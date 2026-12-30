<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\UserActivityResource;
use App\Services\Users\Queries\ListUserActivityQuery;
use App\Validators\AdministrationPageRequest;
use Illuminate\Http\JsonResponse;

final class UserActivityController extends Controller
{
    public function index(AdministrationPageRequest $request, ListUserActivityQuery $query): JsonResponse
    {
        $page = $query->listUserActivity($request->authenticatedUser(), (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => UserActivityResource::collection(collect($page->items()))->resolve($request),
            'nextCursor' => $page->nextCursor()?->encode()]);
    }
}
