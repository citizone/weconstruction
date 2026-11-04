<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('weconstruction_general_settings')) {
            Schema::table('weconstruction_general_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('weconstruction_general_settings', 'ahrefs_analytics_key')) {
                    $table->string('ahrefs_analytics_key', 100)->nullable()->default('1inyAPLurw5U9kqE9BIvuQ');
                }
                if (! Schema::hasColumn('weconstruction_general_settings', 'ahrefs_analytics_enabled')) {
                    $table->boolean('ahrefs_analytics_enabled')->default(true);
                }
                if (! Schema::hasColumn('weconstruction_general_settings', 'ahrefs_analytics_src')) {
                    $table->string('ahrefs_analytics_src', 255)->nullable()->default('https://analytics.ahrefs.com/analytics.js');
                }
                if (! Schema::hasColumn('weconstruction_general_settings', 'ahrefs_custom_script')) {
                    $table->text('ahrefs_custom_script')->nullable();
                }
                if (! Schema::hasColumn('weconstruction_general_settings', 'custom_header_script')) {
                    $table->text('custom_header_script')->nullable();
                }
                if (! Schema::hasColumn('weconstruction_general_settings', 'custom_body_script')) {
                    $table->text('custom_body_script')->nullable();
                }
            });

            $first = DB::table('weconstruction_general_settings')->first();
            if ($first) {
                DB::table('weconstruction_general_settings')
                    ->where('id', $first->id)
                    ->update([
                        'ahrefs_analytics_key' => $first->ahrefs_analytics_key ?: '1inyAPLurw5U9kqE9BIvuQ',
                        'ahrefs_analytics_enabled' => $first->ahrefs_analytics_enabled ?? true,
                        'ahrefs_analytics_src' => $first->ahrefs_analytics_src ?: 'https://analytics.ahrefs.com/analytics.js',
                        'ahrefs_custom_script' => $first->ahrefs_custom_script ?: '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>',
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('weconstruction_general_settings')) {
            Schema::table('weconstruction_general_settings', function (Blueprint $table): void {
                $columns = [
                    'ahrefs_analytics_key',
                    'ahrefs_analytics_enabled',
                    'ahrefs_analytics_src',
                    'ahrefs_custom_script',
                    'custom_header_script',
                    'custom_body_script',
                ];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('weconstruction_general_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

