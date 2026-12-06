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
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id');
            $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('returned_amount', 10, 2);
            $table->decimal('refund_amount', 10, 2);
            $table->string('refund_method', 50)->nullable();
            $table->text('reason');
            $table->timestamp('returned_at', 6);
            $table->timestamps(6);
            $table->foreign('order_id')->references('id')->on('orders')->restrictOnDelete();
            $table->index(['order_id', 'returned_at']);
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id')->constrained('order_returns')->restrictOnDelete();
            $table->unsignedInteger('order_item_id');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('restock_quantity')->default(0);
            $table->decimal('unit_price', 10, 2);
            $table->foreign('order_item_id')->references('id')->on('order_items')->restrictOnDelete();
            $table->index(['order_item_id', 'order_return_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
    }
};
