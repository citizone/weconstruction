<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('re_categories') && ! Schema::hasColumn('re_categories', 'image')) {
            Schema::table('re_categories', function (Blueprint $table): void {
                $table->string('image', 255)->nullable()->after('content');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('re_categories') && Schema::hasColumn('re_categories', 'image')) {
            Schema::table('re_categories', function (Blueprint $table): void {
                $table->dropColumn('image');
            });
        }
    }
};
