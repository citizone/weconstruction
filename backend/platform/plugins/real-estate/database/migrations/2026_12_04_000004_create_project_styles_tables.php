<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('re_styles')) {
            Schema::create('re_styles', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 140)->nullable()->unique();
                $table->string('status', 60)->default('published');
                $table->integer('order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('re_project_styles')) {
            Schema::create('re_project_styles', function (Blueprint $table): void {
                $table->foreignId('project_id');
                $table->foreignId('style_id');

                $table->primary(['project_id', 'style_id'], 'project_styles_primary');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('re_project_styles');
        Schema::dropIfExists('re_styles');
    }
};
