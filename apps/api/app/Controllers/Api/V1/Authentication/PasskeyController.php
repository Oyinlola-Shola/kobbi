<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Authentication;

use App\Controllers\Controller;
use App\Models\User;
use App\Resources\UserResource;
use App\Services\Authentication\Commands\BeginPasskeyRegistrationCommand;
use App\Services\Authentication\Commands\CompletePasskeyLoginCommand;
use App\Services\Authentication\Commands\DeletePasskeyCommand;
use App\Services\Authentication\Commands\FinishPasskeyRegistrationCommand;
use App\Services\Authentication\Commands\StartPasskeyLoginCommand;
use App\Services\Authentication\Queries\ListPasskeysQuery;
use App\Validators\PasskeyLoginRequest;
use App\Validators\PasskeyReauthenticationRequest;
use App\Validators\PasskeyRegistrationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PasskeyController extends Controller
{
    public function startRegistration(PasskeyReauthenticationRequest $request, BeginPasskeyRegistrationCommand $command): JsonResponse
    {
        $data = $request->validated();

        return response()->json(['data' => $command->beginPasskeyRegistration($request->user(), $data['password'], $data['code'] ?? null, $request)])
            ->header('Cache-Control', 'no-store');
    }

    public function finishRegistration(PasskeyRegistrationRequest $request, FinishPasskeyRegistrationCommand $command): JsonResponse
    {
        $data = $request->validated();
        $command->finishPasskeyRegistration($request->user(), $data['challengeId'], $data['credential'], $data['label'], $request);

        return response()->json(null, 204);
    }

    public function startLogin(Request $request, string $mode, StartPasskeyLoginCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->startPasskeyLogin($mode, $request)])->header('Cache-Control', 'no-store');
    }

    public function finishLogin(PasskeyLoginRequest $request, string $mode, CompletePasskeyLoginCommand $command): JsonResponse
    {
        $data = $request->validated();

        $result = $command->completePasskeyLogin(
            $mode, $data['challengeId'], $data['credential'], $data['deviceName'] ?? null, $request,
        );

        return response()->json(['data' => $result instanceof User ? ['user' => new UserResource($result)] : ['token' => $result]])
            ->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, ListPasskeysQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listPasskeys($request->user())])->header('Cache-Control', 'no-store');
    }

    public function destroy(PasskeyReauthenticationRequest $request, string $id, DeletePasskeyCommand $command): JsonResponse
    {
        $data = $request->validated();
        $command->deletePasskey($request->user(), $id, $data['password'], $data['code'] ?? null);

        return response()->json(null, 204);
    }
}
