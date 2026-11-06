<?php

use Botble\RealEstate\Supports\FrontendPageDefaults;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        FrontendPageDefaults::seedRemainingPages();
    }

    public function down(): void
    {
        // Frontend page content is editable CMS data and must survive rollback.
    }
};
