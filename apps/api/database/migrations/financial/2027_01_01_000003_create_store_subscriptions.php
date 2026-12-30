<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('customer_email');
            $table->string('product_reference', 128);
            $table->bigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('status', 24);
            $table->string('checkout_reference', 128)->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->string('subscription_reference', 128)->nullable()->unique();
            $table->string('customer_reference', 128)->nullable();
            $table->timestampTz('period_end')->nullable();
            $table->timestampTz('provider_event_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestampsTz();
            $table->index(['store_id', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX store_subscription_current ON store_subscriptions (store_id) WHERE status <> 'canceled'");
        Schema::create('store_subscription_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->constrained('store_subscriptions')->restrictOnDelete();
            $table->string('payment_reference', 128)->unique();
            $table->bigInteger('amount_minor');
            $table->bigInteger('fee_minor');
            $table->string('currency', 3);
            $table->foreignUuid('ledger_transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->timestampTz('created_at');
        });
        DB::statement('CREATE TRIGGER store_subscription_payments_immutable BEFORE UPDATE OR DELETE ON store_subscription_payments FOR EACH ROW EXECUTE FUNCTION guard_ledger_account()');
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->string('subscription_reference', 128)->nullable();
            $table->timestampTz('subscription_event_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('store_subscriptions')->whereNotNull('subscription_reference')->exists()) {
            throw new RuntimeException('Provider subscriptions prevent rollback.');
        }
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->dropColumn(['subscription_reference', 'subscription_event_at']);
        });
        Schema::dropIfExists('store_subscription_payments');
        Schema::dropIfExists('store_subscriptions');
    }
};
