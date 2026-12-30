<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE store_opening_payments DROP CONSTRAINT store_opening_payments_store_id_unique');
        DB::statement("CREATE UNIQUE INDEX store_opening_payment_current ON store_opening_payments (store_id) WHERE status <> 'expired'");
    }

    public function down(): void
    {
        if (DB::table('store_opening_payments')->select('store_id')->groupBy('store_id')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Historical opening payments prevent rollback.');
        }
        DB::statement('DROP INDEX store_opening_payment_current');
        DB::statement('ALTER TABLE store_opening_payments ADD CONSTRAINT store_opening_payments_store_id_unique UNIQUE (store_id)');
    }
};
