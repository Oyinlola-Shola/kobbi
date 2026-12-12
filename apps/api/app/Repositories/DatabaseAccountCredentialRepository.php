<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final readonly class DatabaseAccountCredentialRepository implements AccountCredentialRepositoryInterface
{
    public function __construct(private AuthenticationSessionRepositoryInterface $sessions) {}

    public function issue(User $user, string $purpose, #[\SensitiveParameter] string $token, int $minutes): bool
    {
        return DB::transaction(function () use ($user, $purpose, $token, $minutes): bool {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($locked->email !== $user->email || ($purpose === 'verify_email' && $locked->email_verified_at !== null)) {
                return false;
            }
            DB::table('account_credentials')->updateOrInsert(
                ['user_id' => $locked->id, 'purpose' => $purpose],
                ['email' => $locked->email, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes($minutes)],
            );

            return true;
        });
    }

    public function verifyEmail(User $user, #[\SensitiveParameter] string $token): bool
    {
        return DB::transaction(function () use ($user, $token): bool {
            $locked = User::query()->lockForUpdate()->find($user->id);
            if (! $locked || ! $this->consume($locked, 'verify_email', $token)) {
                return false;
            }
            $locked->forceFill(['email_verified_at' => now()])->save();

            return true;
        });
    }

    public function resetPassword(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): bool
    {
        return DB::transaction(function () use ($email, $token, $password): bool {
            $user = User::query()->where('email', mb_strtolower($email))->lockForUpdate()->first();
            if (! $user || ! $this->consume($user, 'reset_password', $token)) {
                return false;
            }
            $this->updatePassword($user, $password);

            return true;
        });
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $currentPassword, #[\SensitiveParameter] string $newPassword): bool
    {
        return DB::transaction(function () use ($user, $currentPassword, $newPassword): bool {
            $locked = User::query()->lockForUpdate()->find($user->id);
            if (! $locked || ! Hash::check($currentPassword, $locked->password)) {
                return false;
            }
            $this->updatePassword($locked, $newPassword);

            return true;
        });
    }

    private function consume(User $user, string $purpose, #[\SensitiveParameter] string $token): bool
    {
        $credential = DB::table('account_credentials')->where('user_id', $user->id)
            ->where('purpose', $purpose)->lockForUpdate()->first();
        if (! $credential || $credential->email !== $user->email || now()->greaterThanOrEqualTo($credential->expires_at)
            || ! hash_equals($credential->token_hash, hash('sha256', $token))) {
            return false;
        }
        DB::table('account_credentials')->where('user_id', $user->id)->where('purpose', $purpose)->delete();

        return true;
    }

    private function updatePassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        $this->sessions->revokeAll($user);
        DB::table('authenticator_secrets')->where('user_id', $user->id)->whereNull('confirmed_at')->delete();
        DB::table('passkey_challenges')->where('user_id', $user->id)->where('purpose', 'registration')->delete();
        DB::table('account_credentials')->where('user_id', $user->id)->where('purpose', 'reset_password')->delete();
    }
}
