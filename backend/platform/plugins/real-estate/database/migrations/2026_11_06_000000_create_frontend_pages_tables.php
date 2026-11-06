<?php

use Botble\RealEstate\Supports\FrontendPageDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('frontend_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 120);
            $table->string('status', 20)->default('draft')->index();
            $table->json('seo')->nullable();
            $table->timestamps();
        });

        Schema::create('frontend_page_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('frontend_pages')->cascadeOnDelete();
            $table->string('section_key', 120);
            $table->string('section_type', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('published')->index();
            $table->json('content');
            $table->timestamps();

            $table->unique(['page_id', 'section_key']);
            $table->index(['page_id', 'status', 'sort_order']);
        });

        FrontendPageDefaults::seed();
    }

    public function down(): void
    {
        Schema::dropIfExists('frontend_page_sections');
        Schema::dropIfExists('frontend_pages');
    }
};
