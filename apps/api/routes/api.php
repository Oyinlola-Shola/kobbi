<?php

use App\Controllers\Api\V1\Authentication\AuthenticationController;
use App\Controllers\Api\V1\Users\AuthenticatedUserController;
use App\Middlewares\VerifyTurnstile;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::middleware(EnsureFrontendRequestsAreStateful::class)->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware(['throttle:authentication', VerifyTurnstile::class])->group(function (): void {
        Route::post('/auth/register', [AuthenticationController::class, 'register']);
        Route::post('/auth/login', [AuthenticationController::class, 'login']);
        Route::post('/auth/token', [AuthenticationController::class, 'createToken']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthenticationController::class, 'logout']);
        Route::get('/users/me', [AuthenticatedUserController::class, 'showAuthenticatedUser'])
            ->name('users.me');
    });
});
