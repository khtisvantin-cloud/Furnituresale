<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (['purchases', 'purchase_items', 'order_payments', 'order_returns', 'order_return_items', 'cashier_shifts'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                DB::statement("ALTER TABLE `{$tableName}` ENGINE=InnoDB");
            }
        }
    }

    public function down(): void
    {
        throw new LogicException('Stock transaction tables must remain transactional; reverting them to MyISAM is unsafe.');
    }
};
