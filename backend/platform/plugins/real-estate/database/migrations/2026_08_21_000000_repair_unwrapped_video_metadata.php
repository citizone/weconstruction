<?php

use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repairs video metadata written by the old CSV importer.
 *
 * meta_value is cast to json and every reader takes $field->meta_value[0], so values must be stored
 * wrapped in an array (that is what MetaBox::saveMetaBoxData does). The importer used to create the
 * row directly with a bare string, which json-encodes to "https://..." and reads back as "h" — the
 * first character of the string.
 *
 * This wraps any bare-string value so it reads correctly again. Rows already stored as arrays are
 * left untouched, which also makes the migration idempotent.
 *
 * Note: rows that were read and re-saved while corrupted cannot be recovered here — the original URL
 * is gone and those listings need re-importing.
 */
return new class () extends Migration {
    protected array $keys = ['video_url', 'video_thumbnail'];

    public function up(): void
    {
        if (! Schema::hasTable('meta_boxes')) {
            return;
        }

        DB::table('meta_boxes')
            ->whereIn('meta_key', $this->keys)
            ->whereIn('reference_type', [Property::class, Project::class])
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $decoded = json_decode((string) $row->meta_value, true);

                    // Already an array => written through saveMetaBoxData, nothing to do.
                    if (is_array($decoded)) {
                        continue;
                    }

                    // Not decodable at all => leave it alone rather than guess.
                    if (! is_string($decoded) || $decoded === '') {
                        continue;
                    }

                    DB::table('meta_boxes')
                        ->where('id', $row->id)
                        ->update(['meta_value' => json_encode([$decoded])]);
                }
            });
    }

    public function down(): void
    {
        // No down migration: unwrapping would restore a known-broken state.
    }
};
