<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $tables = [
            'users',
            'customers',
            'categories',
            'products',
            'orders',
            'order_items',
            'order_payments',
            'order_returns',
            'order_return_items',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                DB::statement("ALTER TABLE `{$tableName}` ENGINE=InnoDB");
            }
        }

        $relationships = [
            ['table' => 'orders', 'column' => 'user_id', 'refTable' => 'users', 'nullable' => false, 'onDelete' => 'RESTRICT'],
            ['table' => 'orders', 'column' => 'customer_id', 'refTable' => 'customers', 'nullable' => true, 'onDelete' => 'SET NULL'],
            ['table' => 'order_items', 'column' => 'order_id', 'refTable' => 'orders', 'nullable' => false, 'onDelete' => 'CASCADE'],
            ['table' => 'order_items', 'column' => 'product_id', 'refTable' => 'products', 'nullable' => false, 'onDelete' => 'RESTRICT'],
            ['table' => 'order_payments', 'column' => 'order_id', 'refTable' => 'orders', 'nullable' => false, 'onDelete' => 'CASCADE'],
            ['table' => 'order_payments', 'column' => 'received_by', 'refTable' => 'users', 'nullable' => true, 'onDelete' => 'SET NULL'],
            ['table' => 'order_returns', 'column' => 'order_id', 'refTable' => 'orders', 'nullable' => false, 'onDelete' => 'RESTRICT'],
            ['table' => 'order_returns', 'column' => 'processed_by', 'refTable' => 'users', 'nullable' => false, 'onDelete' => 'RESTRICT'],
            ['table' => 'order_return_items', 'column' => 'order_return_id', 'refTable' => 'order_returns', 'nullable' => false, 'onDelete' => 'RESTRICT'],
            ['table' => 'order_return_items', 'column' => 'order_item_id', 'refTable' => 'order_items', 'nullable' => false, 'onDelete' => 'RESTRICT'],
        ];

        foreach ($relationships as $rel) {
            if (
                ! Schema::hasTable($rel['table'])
                || ! Schema::hasTable($rel['refTable'])
                || ! Schema::hasColumn($rel['table'], $rel['column'])
            ) {
                continue;
            }

            if ($this->hasForeignKeyOnColumn($rel['table'], $rel['column'])) {
                continue;
            }

            $parentColumnType = $this->columnType($rel['refTable'], 'id');

            if ($parentColumnType === null) {
                continue;
            }

            $nullability = $rel['nullable'] ? 'NULL' : 'NOT NULL';
            DB::statement(
                "ALTER TABLE `{$rel['table']}` MODIFY COLUMN `{$rel['column']}` {$parentColumnType} {$nullability}"
            );

            $constraintName = "{$rel['table']}_{$rel['column']}_foreign";
            DB::statement(
                "ALTER TABLE `{$rel['table']}` ADD CONSTRAINT `{$constraintName}` FOREIGN KEY (`{$rel['column']}`) REFERENCES `{$rel['refTable']}` (`id`) ON DELETE {$rel['onDelete']}"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $foreignKeysToDrop = [
            'order_payments' => ['order_id', 'received_by'],
            'order_items' => ['order_id', 'product_id'],
            'orders' => ['user_id', 'customer_id'],
        ];

        foreach ($foreignKeysToDrop as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($columns as $column) {
                if ($this->hasForeignKeyOnColumn($tableName, $column)) {
                    Schema::table($tableName, function (Blueprint $table) use ($column): void {
                        $table->dropForeign([$column]);
                    });
                }
            }
        }
    }

    private function hasForeignKeyOnColumn(string $tableName, string $column): bool
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (in_array($column, $foreignKey['columns'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function columnType(string $tableName, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tableName, $column]
        );

        return $row?->COLUMN_TYPE ?? null;
    }
};
