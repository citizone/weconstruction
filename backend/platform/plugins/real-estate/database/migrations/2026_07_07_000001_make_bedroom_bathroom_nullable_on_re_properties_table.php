<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The earlier "change to decimal" migration intended these columns to be nullable
 * but Laravel's ->change() did not reliably apply nullable on the decimal columns,
 * leaving them NOT NULL. Under STRICT_TRANS_TABLES, submitting the property form with
 * an empty "Number of bedrooms"/"Number of bathrooms" (converted to NULL) throws a
 * 1048 "Column cannot be null" error -> 500. Force nullable via raw SQL to guarantee it.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('re_properties')) {
            return;
        }

        foreach (['number_bedroom', 'number_bathroom'] as $column) {
            if (! Schema::hasColumn('re_properties', $column)) {
                continue;
            }

            if ($this->isNullable($column)) {
                continue;
            }

            DB::statement("ALTER TABLE `re_properties` MODIFY `{$column}` DECIMAL(8,1) NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // No-op: reverting to NOT NULL would re-introduce the 500 error.
    }

    protected function isNullable(string $column): bool
    {
        $result = DB::selectOne(
            'SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['re_properties', $column]
        );

        return $result && strtoupper($result->IS_NULLABLE) === 'YES';
    }
};
