<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Enums\PlatformPermission;
use App\Services\Administration\Commands\GrantPlatformPermissionCommand;
use App\Validators\GrantPlatformPermissionRequest;
use Illuminate\Http\Response;

final class PlatformPermissionController extends Controller
{
    public function grant(string $administratorId, GrantPlatformPermissionRequest $request, GrantPlatformPermissionCommand $command): Response
    {
        $data = $request->validated();
        $command->grantPlatformPermission(
            $request->authenticatedUser(), $administratorId, PlatformPermission::from($data['permission']), $data['reason'],
        );
        return response()->noContent();
    }
}
