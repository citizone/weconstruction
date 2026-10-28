<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('posts')) {
            return;
        }

        $realImages = [
            'imae-home-1.png',
            'image-1.png',
            'image-2.png',
            'image-3.png',
            'image-4.png',
            'image-5.png',
            'image-6.png',
            'image-7.png',
        ];

        $posts = DB::table('posts')
            ->select('id', 'image')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($posts as $idx => $post) {
            $img = trim((string) $post->image);
            if (empty($img) || str_contains($img, 'news/1.jpg') || str_contains($img, '600x600')) {
                $assigned = $realImages[$idx % count($realImages)];
                DB::table('posts')
                    ->where('id', $post->id)
                    ->update(['image' => $assigned]);
            }
        }
    }

    public function down(): void
    {
        // No rollback needed
    }
};

