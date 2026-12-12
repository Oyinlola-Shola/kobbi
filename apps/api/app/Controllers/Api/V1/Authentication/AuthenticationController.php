<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Authentication;

use App\Controllers\Controller;
use App\Resources\UserResource;
use App\Services\Authentication\Commands\CreateTokenCommand;
use App\Services\Authentication\Commands\LoginCommand;
use App\Services\Authentication\Commands\LogoutCommand;
use App\Services\Users\Commands\CreateUserCommand;
use App\Services\Users\Dtos\CreateUserData;
use App\Validators\LoginRequest;
use App\Validators\RegistrationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthenticationController extends Controller
{
    public function register(RegistrationRequest $request, CreateUserCommand $command): JsonResponse
    {
        $data = $request->validated();
        $user = $command->createUser(new CreateUserData($data['name'], $data['email'], $data['password']));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request, LoginCommand $command): UserResource
    {
        $data = $request->validated();

        return new UserResource($command->login($data['email'], $data['password'], $request, $data['code'] ?? null));
    }

    public function createToken(LoginRequest $request, CreateTokenCommand $command): JsonResponse
    {
        $data = $request->validated();

        return response()->json(['data' => ['token' => $command->createToken($data['email'], $data['password'], $data['deviceName'], $data['code'] ?? null)]])
            ->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request, LogoutCommand $command): JsonResponse
    {
        $command->logout($request);

        return response()->json(null, 204);
    }
}
