<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Middlewares\StrictAuthenticatedRateLimit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    protected bool $useProductionAuthenticatedRateLimit = false;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        if (! $this->useProductionAuthenticatedRateLimit) {
            $user = $this->app['request']->user();
            if ($user !== null) {
                RateLimiter::clear(StrictAuthenticatedRateLimit::key($user->getAuthIdentifier()));
            }
        }

        return $response;
    }

    protected function setUp(): void
    {
        parent::setUp();
        TestResponse::macro('assertApiErrorCode', function (string $code): TestResponse {
            $this->assertJsonStructure(['error' => ['code', 'message', 'details', 'retryable']]);
            return $this->assertJsonPath('error.code', $code);
        });
        TestResponse::macro('assertApiValidationErrors', function (array|string $fields): TestResponse {
            $this->assertApiErrorCode('REQUEST_VALIDATION_FAILED');
            $errors = $this->json('error.details.fields');
            Assert::assertIsArray($errors);
            foreach ((array) $fields as $field) {
                Assert::assertArrayHasKey($field, $errors);
            }
            return $this;
        });
    }
}
