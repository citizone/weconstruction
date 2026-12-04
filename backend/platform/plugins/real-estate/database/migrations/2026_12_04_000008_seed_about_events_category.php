<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * About page, "events" section at the bottom: show posts from the blog
 * category "Hoat dong noi bo" (internal activities). The category slug is
 * stored in the section content so admins can point the section at any
 * other category later; the category itself is created in Blog > Categories.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('frontend_pages')->where('slug', 'about')->first();

        if (! $page) {
            return;
        }

        $section = DB::table('frontend_page_sections')
            ->where('page_id', $page->id)
            ->where('section_key', 'events')
            ->first();

        if (! $section) {
            return;
        }

        $content = json_decode($section->content ?? '{}', true) ?: [];

        if (empty($content['category_slug']) && empty($content['tag_id']) && empty($content['items'])) {
            $content['category_slug'] = 'hoat-dong-noi-bo';
            DB::table('frontend_page_sections')
                ->where('id', $section->id)
                ->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
    }

    public function down(): void
    {
        $page = DB::table('frontend_pages')->where('slug', 'about')->first();

        if (! $page) {
            return;
        }

        $section = DB::table('frontend_page_sections')
            ->where('page_id', $page->id)
            ->where('section_key', 'events')
            ->first();

        if (! $section) {
            return;
        }

        $content = json_decode($section->content ?? '{}', true) ?: [];
        unset($content['category_slug']);
        DB::table('frontend_page_sections')
            ->where('id', $section->id)
            ->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
};
