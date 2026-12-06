<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->engine = 'InnoDB';
            $table->integer('product_id')->nullable();
            $table->string('product_name');
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->integer('user_id')->nullable()->index();
            $table->string('user_name');
            $table->string('movement_type', 40);
            $table->integer('quantity_delta');
            $table->unsignedBigInteger('stock_before');
            $table->unsignedBigInteger('stock_after');
            $table->string('reason', 500)->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->unsignedInteger('reference_id')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
            $table->index(['movement_type', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        DB::table('products')
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->chunkById(500, function ($products): void {
                $createdAt = now();
                $openingBalances = $products->map(fn ($product): array => [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'user_id' => null,
                    'user_name' => 'System',
                    'movement_type' => 'opening_balance',
                    'quantity_delta' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'reason' => 'Opening balance when stock tracking was enabled.',
                    'reference_type' => 'product',
                    'reference_id' => $product->id,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ])->all();

                if ($openingBalances !== []) {
                    DB::table('stock_movements')->insert($openingBalances);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
