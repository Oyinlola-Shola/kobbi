<?php

use App\Controllers\Api\V1\Authentication\AuthenticationController;
use App\Controllers\Api\V1\Authentication\AccountCredentialController;
use App\Controllers\Api\V1\Authentication\DeviceController;
use App\Controllers\Api\V1\Authentication\AuthenticatorController;
use App\Controllers\Api\V1\Authentication\PasskeyController;
use App\Controllers\Api\V1\Users\AuthenticatedUserController;
use App\Controllers\Api\V1\Users\UserAddressController;
use App\Controllers\Api\V1\Users\UserProfileController;
use App\Controllers\Api\V1\Users\UserPreferencesController;
use App\Controllers\Api\V1\Stores\StoreController;
use App\Controllers\Api\V1\Stores\SellerVerificationController;
use App\Middlewares\VerifyTurnstile;
use App\Middlewares\VerifyAuthenticationSession;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::middleware(EnsureFrontendRequestsAreStateful::class)->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('throttle:authentication')->group(function (): void {
        Route::post('/auth/passkeys/login/{mode}/options', [PasskeyController::class, 'startLogin'])
            ->whereIn('mode', ['session', 'token']);
        Route::post('/auth/password/reset/request', [AccountCredentialController::class, 'requestReset']);
        Route::post('/auth/password/reset', [AccountCredentialController::class, 'reset']);
    });
    Route::middleware(['throttle:authentication', VerifyTurnstile::class])->group(function (): void {
        Route::post('/auth/passkeys/login/{mode}', [PasskeyController::class, 'finishLogin'])
            ->whereIn('mode', ['session', 'token']);
        Route::post('/auth/register', [AuthenticationController::class, 'register']);
        Route::post('/auth/login', [AuthenticationController::class, 'login']);
        Route::post('/auth/token', [AuthenticationController::class, 'createToken']);
    });

    Route::middleware(['auth:sanctum', VerifyAuthenticationSession::class])->group(function (): void {
        Route::post('/auth/logout', [AuthenticationController::class, 'logout']);
        Route::get('/auth/devices', [DeviceController::class, 'index']);
        Route::get('/auth/passkeys', [PasskeyController::class, 'index']);
        Route::delete('/auth/devices/{type}/{id}', [DeviceController::class, 'destroy'])
            ->whereIn('type', ['sessions', 'tokens']);
        Route::middleware('throttle:authentication')->group(function (): void {
            Route::post('/auth/passkeys/registration/options', [PasskeyController::class, 'startRegistration']);
            Route::post('/auth/passkeys/registration', [PasskeyController::class, 'finishRegistration']);
            Route::delete('/auth/passkeys/{id}', [PasskeyController::class, 'destroy'])->whereUuid('id');
            Route::post('/auth/email/verification/request', [AccountCredentialController::class, 'sendVerification']);
            Route::post('/auth/email/verification', [AccountCredentialController::class, 'verify']);
            Route::post('/auth/password/change', [AccountCredentialController::class, 'change']);
            Route::post('/auth/authenticator/setup', [AuthenticatorController::class, 'begin']);
            Route::post('/auth/authenticator/confirm', [AuthenticatorController::class, 'confirm']);
            Route::delete('/auth/authenticator', [AuthenticatorController::class, 'destroy']);
        });
        Route::get('/users/me', [AuthenticatedUserController::class, 'showAuthenticatedUser'])
            ->name('users.me');
        Route::patch('/users/me', [UserProfileController::class, 'update']);
        Route::get('/users/me/addresses', [UserAddressController::class, 'index']);
        Route::post('/users/me/addresses', [UserAddressController::class, 'store']);
        Route::patch('/users/me/addresses/{addressId}', [UserAddressController::class, 'update'])->whereUuid('addressId');
        Route::delete('/users/me/addresses/{addressId}', [UserAddressController::class, 'destroy'])->whereUuid('addressId');
        Route::get('/users/me/preferences', [UserPreferencesController::class, 'show']);
        Route::patch('/users/me/preferences', [UserPreferencesController::class, 'update']);
        Route::get('/users/me/stores', [StoreController::class, 'index']);
        Route::post('/stores', [StoreController::class, 'store']);
        Route::get('/stores/{storeId}/verification', [SellerVerificationController::class, 'show'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/onboarding-links', [SellerVerificationController::class, 'store'])->whereUuid('storeId');
    });
});
