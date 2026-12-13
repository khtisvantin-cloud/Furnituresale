<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cashier_shifts')) {
            return;
        }

        foreach (['orders', 'order_payments', 'order_returns'] as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'cashier_shift_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('cashier_shift_id')
                    ->nullable()
                    ->constrained('cashier_shifts')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['order_returns', 'order_payments', 'orders'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'cashier_shift_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('cashier_shift_id');
            });
        }
    }
};
