<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Authentication;

use App\Controllers\Controller;
use App\Services\Authentication\Commands\BeginAuthenticatorSetupCommand;
use App\Services\Authentication\Commands\ConfirmAuthenticatorSetupCommand;
use App\Services\Authentication\Commands\DisableAuthenticatorCommand;
use App\Validators\AuthenticatorCodeRequest;
use App\Validators\AuthenticatorSetupRequest;
use Illuminate\Http\JsonResponse;

final class AuthenticatorController extends Controller
{
    public function begin(AuthenticatorSetupRequest $request, BeginAuthenticatorSetupCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->beginAuthenticatorSetup($request->user(), $request->validated('password'))])
            ->header('Cache-Control', 'no-store');
    }

    public function confirm(AuthenticatorCodeRequest $request, ConfirmAuthenticatorSetupCommand $command): JsonResponse
    {
        $command->confirmAuthenticatorSetup($request->user(), $request->validated('code'));

        return response()->json(null, 204);
    }

    public function destroy(AuthenticatorCodeRequest $request, DisableAuthenticatorCommand $command): JsonResponse
    {
        $command->disableAuthenticator($request->user(), $request->validated('password'), $request->validated('code'));

        return response()->json(null, 204);
    }
}
