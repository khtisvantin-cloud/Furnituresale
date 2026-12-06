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
        if (Schema::hasColumn('products', 'reorder_level')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('reorder_level')->default(5);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('products', 'reorder_level')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('reorder_level');
        });
    }
};
