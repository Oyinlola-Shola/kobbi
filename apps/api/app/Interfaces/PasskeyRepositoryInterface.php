<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Closure;

interface PasskeyRepositoryInterface
{
    public function createChallenge(string $purpose, ?string $userId, string $options, ?string $binding = null): string;

    public function consumeChallenge(string $id, string $purpose, ?string $userId, ?string $binding = null): ?string;

    public function add(User $user, string $credentialId, string $record, string $label): bool;

    public function list(User $user): array;

    public function delete(User $user, string $id): bool;

    public function hasAccessToken(User $user, string $tokenId): bool;

    public function findOwnerId(string $credentialId): ?string;

    public function withCredential(User $user, string $credentialId, Closure $operation): mixed;
}
