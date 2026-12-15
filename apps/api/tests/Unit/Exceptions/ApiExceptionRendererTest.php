<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\ApiExceptionRenderer;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApiExceptionRendererTest extends TestCase
{
    public function test_api_internal_errors_are_redacted_and_web_errors_are_not_intercepted(): void
    {
        $renderer = new ApiExceptionRenderer();
        $response = $renderer->render(new RuntimeException('private diagnostic'), Request::create('/api/v1/test'));

        self::assertNotNull($response);
        self::assertSame(500, $response->getStatusCode());
        self::assertSame('INTERNAL_SERVER_ERROR', $response->getData(true)['error']['code']);
        self::assertSame('An unexpected error occurred.', $response->getData(true)['error']['message']);
        self::assertFalse($response->getData(true)['error']['retryable']);
        self::assertNull($renderer->render(new RuntimeException('web diagnostic'), Request::create('/account')));
    }
}
