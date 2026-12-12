<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class DatabaseAuthenticatorRepository implements AuthenticatorRepositoryInterface
{
    public function withUserLock(User $user, Closure $operation): mixed
    {
        return DB::transaction(function () use ($user, $operation): mixed {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();

            return $operation();
        });
    }

    public function beginSetup(User $user, #[\SensitiveParameter] string $secret): bool
    {
        return DB::transaction(function () use ($user, $secret): bool {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $record = DB::table('authenticator_secrets')->where('user_id', $user->id)->first();
            if ($record !== null && $record->confirmed_at !== null) {
                return false;
            }
            DB::table('authenticator_secrets')->updateOrInsert(['user_id' => $user->id], [
                'encrypted_secret' => Crypt::encryptString($secret),
                'setup_expires_at' => now()->addMinutes(10),
                'last_used_step' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]);

            return true;
        });
    }

    public function confirmSetup(User $user, Closure $verify): bool
    {
        return DB::transaction(function () use ($user, $verify): bool {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $record = DB::table('authenticator_secrets')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($record === null || $record->confirmed_at !== null || $record->setup_expires_at === null
                || now()->greaterThanOrEqualTo($record->setup_expires_at)) {
                return false;
            }
            $step = $verify(Crypt::decryptString($record->encrypted_secret), null);
            if ($step === false) {
                return false;
            }
            DB::table('authenticator_secrets')->where('user_id', $user->id)->update([
                'confirmed_at' => now(), 'setup_expires_at' => null, 'last_used_step' => $step, 'updated_at' => now(),
            ]);
            $this->revokeCredentials($user);

            return true;
        });
    }

    public function verifyIfEnabled(User $user, Closure $verify): bool
    {
        return DB::transaction(function () use ($user, $verify): bool {
            $record = DB::table('authenticator_secrets')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($record === null || $record->confirmed_at === null) {
                return true;
            }
            $step = $verify(
                Crypt::decryptString($record->encrypted_secret),
                $record->last_used_step === null ? null : (int) $record->last_used_step,
            );
            if ($step === false) {
                return false;
            }
            DB::table('authenticator_secrets')->where('user_id', $user->id)
                ->update(['last_used_step' => $step, 'updated_at' => now()]);

            return true;
        });
    }

    public function disable(User $user, Closure $verify): bool
    {
        return DB::transaction(function () use ($user, $verify): bool {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $record = DB::table('authenticator_secrets')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($record === null || $record->confirmed_at === null
                || $verify(Crypt::decryptString($record->encrypted_secret), (int) $record->last_used_step) === false) {
                return false;
            }
            DB::table('authenticator_secrets')->where('user_id', $user->id)->delete();
            $this->revokeCredentials($user);

            return true;
        });
    }

    private function revokeCredentials(User $user): void
    {
        DB::table('authentication_sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        DB::table('passkey_challenges')->where('user_id', $user->id)->where('purpose', 'registration')->delete();
    }
}
