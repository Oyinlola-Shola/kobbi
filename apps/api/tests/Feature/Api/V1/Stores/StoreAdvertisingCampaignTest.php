<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use App\Interfaces\StoreBillingProviderInterface;
use App\Services\Advertising\Commands\ReconcileAdvertisingCheckoutCommand;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use App\Enums\PlatformRole;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreAdvertisingCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaigns_require_store_access_and_platform_approval(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        [$store, $product] = $this->product($owner);
        $input = ['productId' => $product->id, 'name' => 'Lamp campaign', 'budgetMinor' => 10000, 'currency' => 'NGN'];
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/stores/$store->id/advertising/campaigns", $input)->assertNotFound();
        $this->getJson('/api/v1/administration/advertising/campaigns')->assertForbidden();
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/$store->id/advertising/campaigns", [...$input, 'budgetMinor' => 0])->assertUnprocessable();
        $id = $this->postJson("/api/v1/stores/$store->id/advertising/campaigns", $input)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->assertDatabaseHas('advertising_campaigns', ['id' => $id, 'store_id' => $store->id, 'status' => 'pending']);
        $this->postJson("/api/v1/administration/advertising/campaigns/$id/moderation",
            ['status' => 'approved', 'reason' => 'Approved product'])->assertForbidden();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/administration/advertising/campaigns/$id/moderation",
            ['status' => 'approved', 'reason' => 'Approved product'])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/administration/advertising/campaigns/$id/moderation",
            ['status' => 'approved', 'reason' => 'Approved product'])->assertConflict();
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/$store->id/advertising/campaigns/$id/pause")
            ->assertOk()->assertJsonPath('data.status', 'paused');
        $this->patchJson("/api/v1/stores/$store->id/advertising/campaigns/$id", $input)
            ->assertOk()->assertJsonPath('data.status', 'pending');
    }

    public function test_funded_placements_bill_only_valid_deduplicated_events(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'kobbi.advertising.enabled' => true, 'kobbi.advertising.maximum_budget_minor' => 10000,
            'kobbi.advertising.impression_price_minor' => 10, 'kobbi.advertising.click_price_minor' => 50]);
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        [$store, $product] = $this->product($owner);
        $wallets = app(WalletLedgerRepositoryInterface::class);
        $accounts = $wallets->provisionWallet($store->id, 'NGN')->accounts->keyBy(fn ($account) => $account->type->value);
        $money = Money::fromMinorUnits(1000, 'NGN');
        app(PostLedgerTransactionCommand::class)->postLedgerTransaction('seed-ad', 'seed-ad', [
            new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Debit, $money),
            new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Credit, $money),
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($owner);
        $path = "/api/v1/stores/$store->id/advertising/campaigns";
        $id = $this->postJson($path, ['productId' => $product->id, 'name' => 'Campaign', 'budgetMinor' => 500, 'currency' => 'NGN'])
            ->assertCreated()->json('data.id');
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/administration/advertising/campaigns/$id/moderation", ['status' => 'approved', 'reason' => 'Reviewed'])->assertOk();
        Sanctum::actingAs($owner);
        $this->postJson("$path/$id/fund", ['amountMinor' => 300], ['Idempotency-Key' => 'fund'])->assertOk()
            ->assertJsonPath('data.fundedMinor', 300);
        $this->postJson("$path/$id/fund", ['amountMinor' => 300], ['Idempotency-Key' => 'fund'])->assertOk();
        $this->postJson("$path/$id/fund", ['amountMinor' => 301], ['Idempotency-Key' => 'fund'])->assertConflict();
        $token = $this->getJson('/api/v1/discovery/home')->assertOk()->assertJsonPath('data.sponsored.0.product.isSponsored', true)
            ->json('data.sponsored.0.token');
        $this->postJson('/api/v1/advertising/events', ['token' => 'forged', 'type' => 'impression'])->assertUnprocessable();
        $this->postJson('/api/v1/advertising/events', ['token' => $token, 'type' => 'click'])->assertConflict();
        foreach (['impression', 'impression', 'click', 'click'] as $type) {
            $this->postJson('/api/v1/advertising/events', ['token' => $token, 'type' => $type])->assertNoContent();
        }
        $this->assertDatabaseCount('advertising_events', 2);
        $this->assertDatabaseHas('advertising_campaigns', ['id' => $id, 'funded_minor' => 300, 'spent_minor' => 60]);
        $this->assertSame(700, $wallets->balances($owner, $store->id, 'NGN')['withdrawable']);
        $this->postJson("$path/$id/pause")->assertOk()->assertJsonPath('data.fundedMinor', 60);
        $this->postJson("$path/$id/pause")->assertOk();
        $this->assertSame(940, $wallets->balances($owner, $store->id, 'NGN')['withdrawable']);
    }

    public function test_external_funding_is_reserved_verified_and_cannot_be_withdrawn(): void
    {
        config(['kobbi.advertising.enabled' => true, 'kobbi.advertising.maximum_budget_minor' => 10000,
            'kobbi.advertising.impression_price_minor' => 10, 'kobbi.advertising.click_price_minor' => 50,
            'payments.checkout_success_url' => 'https://example.com/success', 'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        [$store, $product] = $this->product($owner);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($owner);
        $path = "/api/v1/stores/$store->id/advertising/campaigns";
        $id = $this->postJson($path, ['productId' => $product->id, 'name' => 'Campaign', 'budgetMinor' => 500, 'currency' => 'NGN'])
            ->assertCreated()->json('data.id');
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/administration/advertising/campaigns/$id/moderation",
            ['status' => 'approved', 'reason' => 'Reviewed'])->assertOk();
        $provider = \Mockery::mock(StoreBillingProviderInterface::class);
        $provider->shouldReceive('initializePlatformPayment')->once()->andReturn(new PaymentInitializationResult('chk_ad', 'https://example.com/ad', null));
        $this->app->instance(StoreBillingProviderInterface::class, $provider);
        Sanctum::actingAs($owner);
        $checkout = $this->postJson("$path/$id/checkout", ['amountMinor' => 300], ['Idempotency-Key' => 'ad'])
            ->assertOk()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->postJson("$path/$id/checkout", ['amountMinor' => 300], ['Idempotency-Key' => 'ad'])->assertOk()->assertJsonPath('data.id', $checkout);
        $this->postJson("$path/$id/checkout", ['amountMinor' => 300], ['Idempotency-Key' => 'other'])->assertConflict();
        $this->postJson("$path/$id/pause")->assertConflict();
        $amount = Money::fromMinorUnits(300, 'NGN');
        $provider->shouldReceive('verifyPlatformPayment')->twice()->andReturn(null,
            new VerifiedPaymentTransaction('ch_ad', 'chk_ad', $checkout, 'succeeded', true, $amount, $amount,
                null, Money::fromMinorUnits(10, 'NGN'), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable()));
        $sessions = \Mockery::mock(\App\Interfaces\StoreSubscriptionProviderInterface::class);
        $sessions->shouldReceive('checkout')->once()->andReturn(['checkout_id' => 'chk_ad', 'status' => 'open']);
        $this->app->instance(\App\Interfaces\StoreSubscriptionProviderInterface::class, $sessions);
        $repository = app(AdvertisingCheckoutRepositoryInterface::class);
        $record = $repository->findByKey(hash('sha256', $store->id.':ad'));
        $reconcile = app(ReconcileAdvertisingCheckoutCommand::class);
        $this->assertFalse($reconcile->reconcileAdvertisingCheckout($record));
        $this->assertTrue($reconcile->reconcileAdvertisingCheckout($record));
        $this->assertDatabaseHas('advertising_checkout_payments', ['id' => $checkout, 'status' => 'paid']);
        $this->postJson("$path/$id/pause")->assertOk()->assertJsonPath('data.status', 'paused');
        $this->assertSame(0, app(WalletLedgerRepositoryInterface::class)->balances($owner, $store->id, 'NGN')['withdrawable']);
        $this->postJson("$path/$id/resume")->assertOk()->assertJsonPath('data.status', 'approved');
    }

    private function product(User $owner): array
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        $product = Product::query()->create(['store_id' => $store->id, 'name' => 'Lamp', 'slug' => 'lamp', 'description' => 'Lamp', 'status' => 'published']);
        $variant = ProductVariant::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active']);
        InventoryItem::query()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 0]);
        $image = MediaFile::query()->create(['user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/lamp', 'visibility' => 'public',
            'mime_type' => 'image/webp', 'expected_size' => 600, 'actual_size' => 600, 'status' => 'uploaded',
            'expires_at' => now()->addHour(), 'uploaded_at' => now()]);
        ProductImage::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0]);

        return [$store, $product];
    }
}
