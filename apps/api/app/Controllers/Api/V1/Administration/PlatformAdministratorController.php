<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Administration\Commands\CreatePlatformAdministratorCommand;
use App\Services\Administration\Queries\ListPlatformAdministratorsQuery;
use App\Validators\AdministrationPageRequest;
use App\Validators\CreatePlatformAdministratorRequest;
use Illuminate\Http\JsonResponse;

final class PlatformAdministratorController extends Controller
{
    public function index(AdministrationPageRequest $request, ListPlatformAdministratorsQuery $query): JsonResponse
    {
        $page = $query->listPlatformAdministrators($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => array_map(fn ($user) => ['id' => $user->id, 'name' => $user->name,
            'role' => $user->platform_role->value], $page->items()), 'nextCursor' => $page->nextCursor()?->encode()]);
    }

    public function store(CreatePlatformAdministratorRequest $request, CreatePlatformAdministratorCommand $command): JsonResponse
    {
        $user = $command->createPlatformAdministrator($request->authenticatedUser(), $request->validated('userId'),
            $request->validated('reason'), $request->validated('password'), $request->validated('code'));

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->platform_role->value]], 201);
    }
}
