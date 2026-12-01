<?php

use Botble\RealEstate\Supports\FrontendPageDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('frontend_pages', function (Blueprint $table): void {
            $table->string('page_type', 20)->default('general')->index();
        });

        DB::table('frontend_pages')
            ->where('slug', 'like', 'service-%')
            ->update(['page_type' => 'service']);

        FrontendPageDefaults::seedServicePages();
    }

    public function down(): void
    {
        Schema::table('frontend_pages', function (Blueprint $table): void {
            $table->dropColumn('page_type');
        });
    }
};
