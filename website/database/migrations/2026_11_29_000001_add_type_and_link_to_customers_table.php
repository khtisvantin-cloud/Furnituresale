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
        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'customer_type')) {
                $table->string('customer_type', 50)->nullable()->index();
            }

            if (! Schema::hasColumn('customers', 'map_or_telegram_link')) {
                $table->string('map_or_telegram_link', 500)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        $columns = array_values(array_filter([
            Schema::hasColumn('customers', 'customer_type') ? 'customer_type' : null,
            Schema::hasColumn('customers', 'map_or_telegram_link') ? 'map_or_telegram_link' : null,
        ]));

        if ($columns !== []) {
            Schema::table('customers', function (Blueprint $table) use ($columns): void {
                if (in_array('customer_type', $columns, true)) {
                    $table->dropIndex(['customer_type']);
                }
                $table->dropColumn($columns);
            });
        }
    }
};
