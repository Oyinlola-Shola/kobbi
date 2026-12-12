<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyAuthenticationSession
{
    public function __construct(private AuthenticationSessionRepositoryInterface $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($request->hasSession() && $user instanceof User && ! $this->sessions->isActive($user, $request->session()->getId())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw new AuthenticationException;
        }

        return $next($request);
    }
}
