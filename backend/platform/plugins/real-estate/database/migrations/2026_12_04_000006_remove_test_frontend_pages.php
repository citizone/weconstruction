<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Remove leftover test frontend pages (e.g. "Test" /
     * service-service-test). They exist only as database records: the
     * frontend route returns 404 and the pages API does not list them,
     * but they still clutter the "Quản trị Website" admin menu, which
     * lists every record regardless of status.
     */
    public function up(): void
    {
        $pageIds = DB::table('frontend_pages')
            ->where('slug', 'like', '%test%')
            ->pluck('id');

        if ($pageIds->isEmpty()) {
            return;
        }

        DB::table('frontend_page_sections')->whereIn('page_id', $pageIds)->delete();
        DB::table('frontend_pages')->whereIn('id', $pageIds)->delete();
    }

    public function down(): void
    {
        // Test data is not restored.
    }
};
