<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Errors\ValidationErrorMessage;
use App\Configs\AuthenticationConfiguration;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class VerifyTurnstile
{
    public function __construct(private readonly AuthenticationConfiguration $configuration) {}

    public function handle(Request $request, Closure $next): Response
    {
        $validated = $request->validate(['turnstileToken' => ['required', 'string', 'max:2048']]);
        $secret = $this->configuration->turnstileSecret();
        abort_unless($secret !== null, 503, ValidationErrorMessage::AUTHENTICATION_VERIFICATION_IS_NOT_CONFIGURED);
        try {
            $response = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $validated['turnstileToken'],
                'remoteip' => $request->ip(),
            ]);
        } catch (ConnectionException) {
            Log::warning('Turnstile verification service is unavailable.');
            abort(503, 'Authentication verification is unavailable.');
        }
        abort_unless($response->successful(), 503, ValidationErrorMessage::AUTHENTICATION_VERIFICATION_IS_UNAVAILABLE);
        $errors = $response->json('error-codes');
        abort_if(is_array($errors) && array_intersect($errors, ['missing-input-secret', 'invalid-input-secret', 'internal-error']), 503, 'Authentication verification is unavailable.');
        abort_unless(is_bool($response->json('success')), 503, ValidationErrorMessage::AUTHENTICATION_VERIFICATION_IS_UNAVAILABLE);
        if ($response->json('success') !== true) {
            throw ValidationException::withMessages(['turnstileToken' => ValidationErrorMessage::VERIFICATION_FAILED_PLEASE_TRY_AGAIN]);
        }

        return $next($request);
    }
}
