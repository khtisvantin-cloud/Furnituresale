<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<array{table: string, column: string, ref_table: string, ref_column: string, constraint: string, on_delete: string}>
     */
    private const FOREIGN_KEYS = [
        [
            'table' => 'products',
            'column' => 'category_id',
            'ref_table' => 'categories',
            'ref_column' => 'id',
            'constraint' => 'products_category_id_foreign',
            'on_delete' => 'SET NULL',
        ],
        [
            'table' => 'purchases',
            'column' => 'supplier_id',
            'ref_table' => 'suppliers',
            'ref_column' => 'id',
            'constraint' => 'purchases_supplier_id_foreign',
            'on_delete' => 'RESTRICT',
        ],
        [
            'table' => 'purchases',
            'column' => 'received_by',
            'ref_table' => 'users',
            'ref_column' => 'id',
            'constraint' => 'purchases_received_by_foreign',
            'on_delete' => 'RESTRICT',
        ],
        [
            'table' => 'purchase_items',
            'column' => 'purchase_id',
            'ref_table' => 'purchases',
            'ref_column' => 'id',
            'constraint' => 'purchase_items_purchase_id_foreign',
            'on_delete' => 'CASCADE',
        ],
        [
            'table' => 'purchase_items',
            'column' => 'product_id',
            'ref_table' => 'products',
            'ref_column' => 'id',
            'constraint' => 'purchase_items_product_id_foreign',
            'on_delete' => 'RESTRICT',
        ],
        [
            'table' => 'stock_movements',
            'column' => 'user_id',
            'ref_table' => 'users',
            'ref_column' => 'id',
            'constraint' => 'stock_movements_user_id_foreign',
            'on_delete' => 'SET NULL',
        ],
        [
            'table' => 'cashier_shifts',
            'column' => 'user_id',
            'ref_table' => 'users',
            'ref_column' => 'id',
            'constraint' => 'cashier_shifts_user_id_foreign',
            'on_delete' => 'RESTRICT',
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();

        // 1. Convert any MyISAM tables (e.g. suppliers, migrations) to InnoDB so FKs & transactions work everywhere
        foreach (['suppliers', 'migrations'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $engine = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$dbName, $table]
            )?->ENGINE;

            if (is_string($engine) && strcasecmp($engine, 'InnoDB') !== 0) {
                DB::statement("ALTER TABLE `{$table}` ENGINE=InnoDB");
            }
        }

        // 2. Convert users.created_at from varchar(255) to TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'created_at')) {
            $colType = DB::selectOne(
                'SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$dbName, 'users', 'created_at']
            )?->DATA_TYPE;

            if (is_string($colType) && strcasecmp($colType, 'timestamp') !== 0) {
                DB::statement("UPDATE `users` SET `created_at` = NOW() WHERE `created_at` IS NULL OR TRIM(`created_at`) = ''");
                DB::statement('ALTER TABLE `users` MODIFY COLUMN `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
            }
        }

        // 3. Align cashier_shifts.user_id type to match users.id (e.g. signed int on legacy schema)
        if (Schema::hasTable('cashier_shifts') && Schema::hasTable('users')) {
            $usersIdType = $this->columnType($dbName, 'users', 'id');
            $shiftUserIdType = $this->columnType($dbName, 'cashier_shifts', 'user_id');

            if ($usersIdType !== null && $shiftUserIdType !== null && strcasecmp($usersIdType, $shiftUserIdType) !== 0) {
                DB::statement("ALTER TABLE `cashier_shifts` MODIFY COLUMN `user_id` {$usersIdType} NOT NULL");
            }
        }

        // 4. Add all 7 missing foreign keys idempotently
        foreach (self::FOREIGN_KEYS as $fk) {
            if (! Schema::hasTable($fk['table']) || ! Schema::hasTable($fk['ref_table'])) {
                continue;
            }
            if (! Schema::hasColumn($fk['table'], $fk['column']) || ! Schema::hasColumn($fk['ref_table'], $fk['ref_column'])) {
                continue;
            }

            if ($this->hasForeignKey($dbName, $fk['table'], $fk['column'], $fk['ref_table'])) {
                continue;
            }

            // Ensure column type matches referenced PK before adding constraint
            $refType = $this->columnType($dbName, $fk['ref_table'], $fk['ref_column']);
            $colMeta = DB::selectOne(
                'SELECT COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$dbName, $fk['table'], $fk['column']]
            );

            if ($refType !== null && $colMeta !== null && strcasecmp($refType, (string) $colMeta->COLUMN_TYPE) !== 0) {
                $nullSql = strtoupper((string) $colMeta->IS_NULLABLE) === 'YES' ? 'NULL' : 'NOT NULL';
                DB::statement("ALTER TABLE `{$fk['table']}` MODIFY COLUMN `{$fk['column']}` {$refType} {$nullSql}");
            }

            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s`(`%s`) ON DELETE %s ON UPDATE CASCADE',
                $fk['table'],
                $fk['constraint'],
                $fk['column'],
                $fk['ref_table'],
                $fk['ref_column'],
                $fk['on_delete']
            ));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();

        foreach (array_reverse(self::FOREIGN_KEYS) as $fk) {
            if (! Schema::hasTable($fk['table'])) {
                continue;
            }

            $exists = DB::selectOne(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
                [$dbName, $fk['table'], $fk['constraint'], 'FOREIGN KEY']
            );

            if ($exists !== null) {
                DB::statement("ALTER TABLE `{$fk['table']}` DROP FOREIGN KEY `{$fk['constraint']}`");
            }
        }
    }

    private function columnType(string $dbName, string $table, string $column): ?string
    {
        $type = DB::selectOne(
            'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$dbName, $table, $column]
        )?->COLUMN_TYPE;

        return is_string($type) ? $type : null;
    }

    private function hasForeignKey(string $dbName, string $table, string $column, string $refTable): bool
    {
        $row = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?',
            [$dbName, $table, $column, $refTable]
        );

        return $row !== null;
    }
};
