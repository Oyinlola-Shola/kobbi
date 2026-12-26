<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Interfaces\PlatformRestrictionRepositoryInterface;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyUserNotRestricted
{
    public function __construct(private PlatformRestrictionRepositoryInterface $restrictions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && $this->restrictions->isUserRestricted($request->user()->id)) {
            throw new AuthenticationException();
        }

        return $next($request);
    }
}
