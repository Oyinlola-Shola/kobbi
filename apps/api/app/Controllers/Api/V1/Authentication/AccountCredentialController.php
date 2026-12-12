<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Authentication;

use App\Controllers\Controller;
use App\Models\User;
use App\Services\Authentication\Commands\ChangePasswordCommand;
use App\Services\Authentication\Commands\RequestPasswordResetCommand;
use App\Services\Authentication\Commands\ResetPasswordCommand;
use App\Services\Authentication\Commands\SendAccountLinkCommand;
use App\Services\Authentication\Commands\VerifyEmailCommand;
use App\Validators\AccountEmailRequest;
use App\Validators\AccountTokenRequest;
use App\Validators\ChangePasswordRequest;
use App\Validators\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AccountCredentialController extends Controller
{
    public function requestReset(AccountEmailRequest $request, RequestPasswordResetCommand $command): JsonResponse
    {
        $command->requestPasswordReset($request->validated('email'));

        return response()->json(null, 202)->header('Cache-Control', 'no-store');
    }

    public function reset(ResetPasswordRequest $request, ResetPasswordCommand $command): JsonResponse
    {
        $data = $request->validated();
        $command->resetPassword($data['email'], $data['token'], $data['password']);

        return response()->json(null, 204)->header('Cache-Control', 'no-store');
    }

    public function sendVerification(Request $request, SendAccountLinkCommand $command): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);
        $command->sendAccountLink($user, 'verify_email');

        return response()->json(null, 202)->header('Cache-Control', 'no-store');
    }

    public function verify(AccountTokenRequest $request, VerifyEmailCommand $command): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);
        $command->verifyEmail($user, $request->validated('token'));

        return response()->json(null, 204)->header('Cache-Control', 'no-store');
    }

    public function change(ChangePasswordRequest $request, ChangePasswordCommand $command): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);
        $data = $request->validated();
        $command->changePassword($user, $data['currentPassword'], $data['password']);

        return response()->json(null, 204)->header('Cache-Control', 'no-store');
    }
}
