<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id');
                $table->unsignedInteger('customer_id')->nullable();
                $table->string('customer_name')->default('');
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->decimal('amount_paid', 10, 2)->default(0);
                $table->text('shipping_address');
                $table->string('payment_method');
                $table->string('status', 50)->default('unpaid');
                $table->timestamp('created_at')->nullable();
                $table->index('user_id');
                $table->index('customer_id');
            });
        } else {
            if (! Schema::hasColumn('orders', 'customer_id')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->unsignedInteger('customer_id')->nullable()->index();
                });
            }

            if (! Schema::hasColumn('orders', 'amount_paid')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->decimal('amount_paid', 10, 2)->default(0);
                });
            }
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('order_id')->index();
                $table->integer('product_id')->index();
                $table->unsignedInteger('quantity');
                $table->decimal('price', 10, 2);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('orders', 'customer_id') ? 'customer_id' : null,
                Schema::hasColumn('orders', 'amount_paid') ? 'amount_paid' : null,
            ]));

            if ($columns !== []) {
                Schema::table('orders', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
