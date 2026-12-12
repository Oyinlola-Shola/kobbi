<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabasePasskeyRepository implements PasskeyRepositoryInterface
{
    public function createChallenge(string $purpose, ?string $userId, string $options, ?string $binding = null): string
    {
        $id = (string) Str::uuid();
        DB::table('passkey_challenges')->where('expires_at', '<', now())->delete();
        DB::table('passkey_challenges')->insert([
            'id' => $id, 'purpose' => $purpose, 'user_id' => $userId, 'options' => $options,
            'binding' => $binding, 'expires_at' => now()->addMinutes(5), 'created_at' => now(),
        ]);

        return $id;
    }

    public function consumeChallenge(string $id, string $purpose, ?string $userId, ?string $binding = null): ?string
    {
        return DB::transaction(function () use ($id, $purpose, $userId, $binding): ?string {
            $query = DB::table('passkey_challenges')->where('id', $id)->where('purpose', $purpose)
                ->where('user_id', $userId)->where('binding', $binding);
            $record = $query->lockForUpdate()->first();
            if ($record === null) {
                return null;
            }
            $query->delete();

            return now()->lessThan($record->expires_at) ? $record->options : null;
        });
    }

    public function add(User $user, string $credentialId, string $record, string $label): bool
    {
        return DB::table('passkeys')->insertOrIgnore([
            'id' => (string) Str::uuid(), 'user_id' => $user->id, 'credential_id' => $credentialId,
            'record' => $record, 'label' => $label, 'created_at' => now(), 'updated_at' => now(),
        ]) === 1;
    }

    public function list(User $user): array
    {
        return DB::table('passkeys')->where('user_id', $user->id)
            ->orderBy('created_at')->get(['id', 'label', 'created_at', 'last_used_at'])->toArray();
    }

    public function delete(User $user, string $id): bool
    {
        return DB::table('passkeys')->where('user_id', $user->id)->where('id', $id)->delete() === 1;
    }

    public function hasAccessToken(User $user, string $tokenId): bool
    {
        return $user->tokens()->whereKey($tokenId)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->lockForUpdate()->first() !== null;
    }

    public function findOwnerId(string $credentialId): ?string
    {
        return DB::table('passkeys')->where('credential_id', $credentialId)->value('user_id');
    }

    public function withCredential(User $user, string $credentialId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($user, $credentialId, $operation): mixed {
            $credential = DB::table('passkeys')->where('user_id', $user->id)
                ->where('credential_id', $credentialId)->lockForUpdate()->first();
            if ($credential === null) {
                return null;
            }
            [$result, $record] = $operation($credential);
            DB::table('passkeys')->where('id', $credential->id)->update([
                'record' => $record, 'last_used_at' => now(), 'updated_at' => now(),
            ]);

            return $result;
        });
    }
}
