<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    protected bool $useProductionAuthenticatedRateLimit = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (! $this->useProductionAuthenticatedRateLimit) {
            RateLimiter::for('authenticated-api', fn (Request $request) => Limit::perMinute(1000)->by('user:'.$request->user()->getAuthIdentifier()));
        }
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
