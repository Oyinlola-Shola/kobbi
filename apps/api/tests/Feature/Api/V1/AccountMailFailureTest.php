<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Errors\AccountMailUnavailableException;
use App\Interfaces\TransactionalMailInterface;
use App\Jobs\SendPasswordResetLink;
use App\Models\User;
use App\Services\Authentication\Commands\SendAccountLinkCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

final class AccountMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_configuration_failure_returns_sanitized_503(): void
    {
        config(['account_mail.verification_url' => null]);
        Log::spy();
        $user = User::factory()->unverified()->create();
        $this->withToken($user->createToken('phone')->plainTextToken)
            ->postJson('/api/v1/auth/email/verification/request')
            ->assertServiceUnavailable()
            ->assertApiErrorCode('SERVICE_UNAVAILABLE')->assertJsonPath('error.retryable', true)
            ->assertJsonMissing(['message' => $user->email]);
        Log::shouldHaveReceived('warning')->once()->with('Account email delivery failed.');
    }

    public function test_delivery_failure_is_sanitized_and_propagated_from_queue_job(): void
    {
        config(['account_mail.password_reset_url' => 'https://app.example/reset']);
        Log::spy();
        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $this->mock(TransactionalMailInterface::class)
            ->shouldReceive('send')->once()->andThrow(new RuntimeException('secret token buyer@example.com'));
        try {
            app()->call([new SendPasswordResetLink($user->email), 'handle']);
            $this->fail('Delivery failure must propagate to the queue worker.');
        } catch (AccountMailUnavailableException $exception) {
            $this->assertSame('Account email delivery is unavailable.', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
            $this->assertStringNotContainsString('secret token', (string) $exception);
            $this->assertStringNotContainsString($user->email, (string) $exception);
        }
        Log::shouldHaveReceived('warning')->once()->with('Account email delivery failed.');
    }

    public function test_verification_mail_failure_returns_503_without_sensitive_details(): void
    {
        config(['account_mail.verification_url' => 'https://app.example/verify', 'app.debug' => true]);
        Log::spy();
        $user = User::factory()->unverified()->create();
        $this->mock(TransactionalMailInterface::class)
            ->shouldReceive('send')->once()->andThrow(new RuntimeException('sensitive mail provider details'));
        $response = $this->withToken($user->createToken('phone')->plainTextToken)
            ->postJson('/api/v1/auth/email/verification/request')->assertServiceUnavailable();
        $this->assertStringNotContainsString('sensitive mail provider details', $response->getContent());
        Log::shouldHaveReceived('warning')->once()->with('Account email delivery failed.');
    }

    public function test_synchronous_queue_failure_does_not_disclose_account_existence(): void
    {
        config(['queue.default' => 'sync', 'account_mail.password_reset_url' => null]);
        Log::spy();
        $user = User::factory()->create();
        $known = $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $unknown = $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertAccepted();
        $this->assertSame($known->getContent(), $unknown->getContent());
        Log::shouldHaveReceived('warning')->once()->with('Account email delivery failed.');
    }

    public function test_asynchronous_reset_requests_enqueue_without_exposing_delivery_failures(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $known = $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $unknown = $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertAccepted();
        $this->assertSame($known->getContent(), $unknown->getContent());
        Queue::assertPushed(SendPasswordResetLink::class, 2);
    }

    public function test_queue_worker_retries_and_records_only_sanitized_failure(): void
    {
        config([
            'queue.default' => 'database',
            'account_mail.password_reset_url' => 'https://app.example/reset',
        ]);
        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $this->mock(TransactionalMailInterface::class)->shouldReceive('send')->twice()
            ->andThrow(new RuntimeException('provider secret token buyer@example.com'));
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 2]);
        $this->assertSame(1, (int) DB::table('jobs')->value('attempts'));
        $this->assertDatabaseCount('failed_jobs', 0);
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 2]);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $failure = DB::table('failed_jobs')->value('exception');
        $this->assertStringContainsString('Account email delivery is unavailable.', $failure);
        $this->assertStringNotContainsString('provider secret token', $failure);
        $this->assertStringNotContainsString($user->email, $failure);
    }

    public function test_invalid_reset_configuration_propagates_from_queue_job(): void
    {
        config(['account_mail.password_reset_url' => 'http://insecure.example/reset']);
        Log::spy();
        $user = User::factory()->create();
        try {
            app(SendAccountLinkCommand::class)->sendAccountLink($user, 'reset_password');
            $this->fail('Invalid configuration must propagate.');
        } catch (AccountMailUnavailableException $exception) {
            $this->assertSame('Account email delivery is unavailable.', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
        Log::shouldHaveReceived('warning')->once()->with('Account email delivery failed.');
    }
}
