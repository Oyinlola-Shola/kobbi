<?php

declare(strict_types=1);

namespace App\Middlewares;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final readonly class StrictAuthenticatedRateLimit
{
    public const int REQUESTS_PER_MINUTE = 5;

    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): mixed
    {
        if (app()->environment('production') && ! in_array(config('cache.limiter') ?? config('cache.default'), ['redis', 'database'], true)) {
            throw new ServiceUnavailableHttpException(null, 'A shared rate limit cache is required.');
        }
        $key = self::key($request->user()->getAuthIdentifier());
        $count = $this->limiter->hit($key, 60);
        if ($count > self::REQUESTS_PER_MINUTE) {
            $retry = $this->limiter->availableIn($key);
            throw new ThrottleRequestsException('Too many requests.', null, [
                'Retry-After' => $retry, 'X-RateLimit-Limit' => self::REQUESTS_PER_MINUTE, 'X-RateLimit-Remaining' => 0,
            ]);
        }
        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) self::REQUESTS_PER_MINUTE);
        $response->headers->set('X-RateLimit-Remaining', (string) (self::REQUESTS_PER_MINUTE - $count));

        return $response;
    }

    public static function key(string $userId): string
    {
        return 'authenticated-api:user:'.$userId;
    }
}
