<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Models\User;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class LoginCommand
{
    public function __construct(private VerifyCredentialsQuery $credentials) {}

    public function login(string $email, #[\SensitiveParameter] string $password, Request $request): User
    {
        abort_unless($request->hasSession(), 400, 'A first-party session is required.');
        $user = $this->credentials->verifyCredentials($email, $password);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $user;
    }
}
