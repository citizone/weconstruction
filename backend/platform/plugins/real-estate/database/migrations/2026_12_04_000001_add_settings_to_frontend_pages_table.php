<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('frontend_pages', 'settings')) {
            Schema::table('frontend_pages', function (Blueprint $table): void {
                $table->json('settings')->nullable()->after('seo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('frontend_pages', 'settings')) {
            Schema::table('frontend_pages', function (Blueprint $table): void {
                $table->dropColumn('settings');
            });
        }
    }
};
