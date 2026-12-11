<?php

use App\Controllers\Api\V1\Users\AuthenticatedUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/users/me', [AuthenticatedUserController::class, 'showAuthenticatedUser'])
            ->name('users.me');
    });
});
