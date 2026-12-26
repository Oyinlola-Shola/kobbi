<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\AdministrationResource;
use App\Services\Administration\Queries\GetAdministrationAccessQuery;
use App\Services\Administration\Queries\GetAdministrationDashboardQuery;
use App\Services\Administration\Queries\GetAdministrationStoreQuery;
use App\Services\Administration\Queries\GetAdministrationUserQuery;
use App\Services\Administration\Queries\ListAdministrationAuditLogsQuery;
use App\Services\Administration\Queries\ListAdministrationStoresQuery;
use App\Services\Administration\Queries\ListAdministrationUsersQuery;
use App\Validators\AdministrationPageRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class AdministrationReadController extends Controller
{
    public function access(OwnAccountRequest $request, GetAdministrationAccessQuery $query): JsonResponse
    {
        return response()->json(['data' => ['permissions' => $query->getAdministrationAccess($request->authenticatedUser())]]);
    }

    public function dashboard(OwnAccountRequest $request, GetAdministrationDashboardQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getAdministrationDashboard($request->authenticatedUser())]);
    }

    public function users(AdministrationPageRequest $request, ListAdministrationUsersQuery $query): JsonResponse
    {
        $page = $query->listAdministrationUsers($request->authenticatedUser(), (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return $this->page($page, AdministrationResource::user(...));
    }

    public function user(OwnAccountRequest $request, string $userId, GetAdministrationUserQuery $query): JsonResponse
    {
        return response()->json(['data' => AdministrationResource::user($query->getAdministrationUser($request->authenticatedUser(), $userId))]);
    }

    public function stores(AdministrationPageRequest $request, ListAdministrationStoresQuery $query): JsonResponse
    {
        $page = $query->listAdministrationStores($request->authenticatedUser(), (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return $this->page($page, AdministrationResource::store(...));
    }

    public function store(OwnAccountRequest $request, string $storeId, GetAdministrationStoreQuery $query): JsonResponse
    {
        return response()->json(['data' => AdministrationResource::store($query->getAdministrationStore($request->authenticatedUser(), $storeId))]);
    }

    public function audit(AdministrationPageRequest $request, ListAdministrationAuditLogsQuery $query): JsonResponse
    {
        $page = $query->listAdministrationAuditLogs($request->authenticatedUser(), (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return $this->page($page, AdministrationResource::audit(...));
    }

    private function page($page, callable $resource): JsonResponse
    {
        return response()->json(['data' => array_map($resource, $page->items()), 'nextCursor' => $page->nextCursor()?->encode()]);
    }
}
