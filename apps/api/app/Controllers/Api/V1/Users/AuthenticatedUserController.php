<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Resources\UserResource;
use Illuminate\Http\Request;

final class AuthenticatedUserController extends Controller
{
    public function showAuthenticatedUser(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
