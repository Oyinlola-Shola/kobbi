<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\AuthenticationDeviceRepositoryInterface;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final class EloquentAuthenticationDeviceRepository implements AuthenticationDeviceRepositoryInterface
{
    public function listTokens(User $user): array
    {
        $current = $user->currentAccessToken();
        $currentId = $current instanceof PersonalAccessToken ? $current->getKey() : null;

        return $user->tokens()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('created_at')->get()->map(fn (PersonalAccessToken $token) => [
                'id' => (string) $token->getKey(),
                'name' => $token->name,
                'lastUsedAt' => $token->last_used_at?->toIso8601String(),
                'createdAt' => $token->created_at?->toIso8601String(),
                'expiresAt' => $token->expires_at?->toIso8601String(),
                'current' => $currentId === $token->getKey(),
            ])->all();
    }

    public function revokeToken(User $user, int $tokenId): bool
    {
        return $user->tokens()->whereKey($tokenId)->delete() === 1;
    }
}
