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
        Schema::create('advertising_checkout_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('advertising_campaigns')->restrictOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('request_key', 64)->unique();
            $table->bigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('status', 24);
            $table->string('checkout_reference', 128)->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->string('payment_reference', 128)->nullable()->unique();
            $table->timestampsTz();
            $table->index(['status', 'updated_at']);
            $table->index(['campaign_id', 'status']);
        });
        DB::statement('ALTER TABLE advertising_checkout_payments ADD CHECK (amount_minor > 0)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_advertising_checkout_payment() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' OR OLD.status IN ('paid', 'expired') THEN
        RAISE EXCEPTION 'Advertising checkout history is immutable';
    END IF;
    IF (NEW.id, NEW.campaign_id, NEW.requested_by, NEW.request_key, NEW.amount_minor, NEW.currency)
        IS DISTINCT FROM (OLD.id, OLD.campaign_id, OLD.requested_by, OLD.request_key, OLD.amount_minor, OLD.currency) THEN
        RAISE EXCEPTION 'Advertising checkout identity is immutable';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER advertising_checkout_payment_guard BEFORE UPDATE OR DELETE ON advertising_checkout_payments
FOR EACH ROW EXECUTE FUNCTION guard_advertising_checkout_payment();
SQL);
    }

    public function down(): void
    {
        if (DB::table('advertising_checkout_payments')->where('status', 'paid')->exists()) {
            throw new RuntimeException('Paid advertising checkouts prevent rollback.');
        }
        Schema::dropIfExists('advertising_checkout_payments');
        DB::statement('DROP FUNCTION guard_advertising_checkout_payment()');
    }
};
