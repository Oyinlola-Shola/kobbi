<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseAuthenticationSessionRepository implements AuthenticationSessionRepositoryInterface
{
    public function __construct(private readonly ConfigurationRepository $configuration) {}

    public function register(User $user, string $sessionId, ?string $userAgent, ?string $ipAddress): void
    {
        DB::table('authentication_sessions')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'session_hash' => hash('sha256', $sessionId),
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 512),
            'ip_address' => $ipAddress,
            'last_active_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function isActive(User $user, string $sessionId): bool
    {
        $session = DB::table('authentication_sessions')->where('user_id', $user->id)
            ->where('session_hash', hash('sha256', $sessionId))
            ->where('last_active_at', '>=', $this->activeSince());
        $session->update(['last_active_at' => now(), 'updated_at' => now()]);

        return $session->exists();
    }

    public function listSessions(User $user, ?string $currentSessionId): array
    {
        $currentHash = $currentSessionId === null ? null : hash('sha256', $currentSessionId);

        return DB::table('authentication_sessions')->where('user_id', $user->id)
            ->where('last_active_at', '>=', $this->activeSince())
            ->orderByDesc('last_active_at')->get()
            ->map(fn ($session) => [
                'id' => $session->id,
                'userAgent' => $session->user_agent,
                'ipAddress' => $session->ip_address,
                'lastActiveAt' => $session->last_active_at,
                'createdAt' => $session->created_at,
                'current' => $currentHash !== null && hash_equals($session->session_hash, $currentHash),
            ])->all();
    }

    public function revoke(User $user, string $sessionId): bool
    {
        return DB::table('authentication_sessions')->where('user_id', $user->id)->where('id', $sessionId)->delete() === 1;
    }

    public function revokeAll(User $user): void
    {
        DB::table('authentication_sessions')->where('user_id', $user->id)->delete();
    }

    public function revokeCurrent(User $user, string $sessionId): void
    {
        DB::table('authentication_sessions')->where('user_id', $user->id)
            ->where('session_hash', hash('sha256', $sessionId))->delete();
    }

    private function activeSince(): Carbon
    {
        return now()->subMinutes((int) $this->configuration->get('session.lifetime'));
    }
}
