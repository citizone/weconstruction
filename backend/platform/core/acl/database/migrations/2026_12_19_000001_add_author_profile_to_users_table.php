<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'author_slug')) {
                $table->string('author_slug')->nullable()->unique()->after('blog_expertise');
            }
            if (! Schema::hasColumn('users', 'author_title')) {
                $table->string('author_title')->nullable()->after('author_slug');
            }
            foreach (['author_bio', 'author_credentials', 'author_experience', 'author_projects'] as $column) {
                if (! Schema::hasColumn('users', $column)) {
                    $table->text($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            foreach (['author_slug', 'author_title', 'author_bio', 'author_credentials', 'author_experience', 'author_projects'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
