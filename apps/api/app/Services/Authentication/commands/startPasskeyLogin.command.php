<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use Illuminate\Http\Request;

final readonly class StartPasskeyLoginCommand
{
    public function __construct(private BeginPasskeyAuthenticationCommand $begin) {}

    public function startPasskeyLogin(string $mode, Request $request): array
    {
        if ($mode === 'session') {
            abort_unless($request->hasSession(), 400, ValidationErrorMessage::FIRST_PARTY_SESSION_REQUIRED);
        }
        $binding = $mode === 'session' ? hash('sha256', $request->session()->getId()) : null;

        return $this->begin->beginPasskeyAuthentication($binding);
    }
}
