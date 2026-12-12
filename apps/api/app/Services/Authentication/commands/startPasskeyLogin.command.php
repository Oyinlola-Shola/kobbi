<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use Illuminate\Http\Request;

final readonly class StartPasskeyLoginCommand
{
    public function __construct(private BeginPasskeyAuthenticationCommand $begin) {}

    public function startPasskeyLogin(string $mode, Request $request): array
    {
        if ($mode === 'session') {
            abort_unless($request->hasSession(), 400, 'A first-party session is required.');
        }
        $binding = $mode === 'session' ? hash('sha256', $request->session()->getId()) : null;

        return $this->begin->beginPasskeyAuthentication($binding);
    }
}
