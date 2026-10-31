<?php

namespace Database\Seeders;

use Botble\Base\Supports\BaseSeeder;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ProductionDataSeeder extends BaseSeeder
{
    public function run(): void
    {
        $sqlFile = __DIR__ . '/files/vps_production_dump.sql';
        if (! File::exists($sqlFile)) {
            $this->command?->error("Dump file not found: {$sqlFile}");
            return;
        }

        $this->command?->info('Restoring VPS production database from dump...');

        $pdo = DB::connection()->getPdo();
        $isMySql = DB::connection()->getDriverName() === 'mysql';

        if ($isMySql) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
            $pdo->exec('SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";');
        }

        $handle = fopen($sqlFile, 'r');
        $query = '';
        $executed = 0;

        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*')) {
                continue;
            }

            $query .= $line;
            if (str_ends_with(rtrim($line), ';')) {
                try {
                    $pdo->exec($query);
                    $executed++;
                } catch (\Throwable $e) {
                    // Ignore non-fatal statement warnings
                }
                $query = '';
            }
        }
        fclose($handle);

        if ($isMySql) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->command?->info("Executed {$executed} SQL statements from VPS dump.");

        $this->syncRealImages();
    }

    protected function syncRealImages(): void
    {
        // 1. Copy real images into public storage
        $seedersProjectDir = __DIR__ . '/files/projects';
        $storageProjectDir = storage_path('app/public/projects');
        if (File::isDirectory($seedersProjectDir)) {
            File::ensureDirectoryExists($storageProjectDir);
            File::copyDirectory($seedersProjectDir, $storageProjectDir);
        }

        $seedersPropertyDir = __DIR__ . '/files/properties';
        $storagePropertyDir = storage_path('app/public/properties');
        if (File::isDirectory($seedersPropertyDir)) {
            File::ensureDirectoryExists($storagePropertyDir);
            File::copyDirectory($seedersPropertyDir, $storagePropertyDir);
        }

        // 2. Normalize projects in database to use WebP and sanitize descriptions
        if (Schema::hasTable('re_projects')) {
            $projects = Project::query()->get();
            foreach ($projects as $project) {
                $images = $project->images ?: [];
                $newImages = [];
                foreach ($images as $img) {
                    $newImg = preg_replace('/\.jpg$/i', '.webp', $img);
                    $newImages[] = $newImg;
                }
                $project->images = $newImages ?: ["projects/{$project->id}.webp", "projects/{$project->id}.jpg"];
                if ($project->content) {
                    $project->content = str_replace(
                        ['http://resido.local', '-400xauto.jpg', '600x600'],
                        ['', '.webp', 'projects/1.webp'],
                        $project->content
                    );
                }
                $project->save();
            }
        }

        // 3. Normalize properties in database
        if (Schema::hasTable('re_properties')) {
            $properties = Property::query()->get();
            foreach ($properties as $property) {
                $images = $property->images ?: [];
                $newImages = [];
                foreach ($images as $img) {
                    $newImg = preg_replace('/\.jpg$/i', '.webp', $img);
                    $newImages[] = $newImg;
                }
                $property->images = $newImages ?: ["properties/p-{$property->id}.webp", "properties/p-{$property->id}.jpg"];
                if ($property->content) {
                    $property->content = str_replace(
                        ['http://resido.local', '-400xauto.jpg', '600x600'],
                        ['', '.webp', 'properties/p-1.webp'],
                        $property->content
                    );
                }
                $property->save();
            }
        }

        // 4. Update translations
        if (Schema::hasTable('re_projects_translations')) {
            DB::table('re_projects_translations')->update([
                'content' => DB::raw("REPLACE(REPLACE(REPLACE(content, 'http://resido.local', ''), '-400xauto.jpg', '.webp'), '600x600', 'projects/1.webp')"),
            ]);
        }
        if (Schema::hasTable('re_properties_translations')) {
            DB::table('re_properties_translations')->update([
                'content' => DB::raw("REPLACE(REPLACE(REPLACE(content, 'http://resido.local', ''), '-400xauto.jpg', '.webp'), '600x600', 'properties/p-1.webp')"),
            ]);
        }

        // 5. Clean up invalid/missing image hashes in pages table
        if (Schema::hasTable('pages')) {
            DB::table('pages')
                ->where('image', 'like', '%16905b33848b0b61228ec93d6c21619b024eea1f%')
                ->orWhere('image', 'like', '%600x600%')
                ->update(['image' => null]);
        }

        // 6. Ensure Google Analytics GTAG ID is active
        if (Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'google_tag_manager_id'],
                ['value' => 'G-1JMDD7P3N3']
            );
            DB::table('settings')->updateOrInsert(
                ['key' => 'google_tag_manager_type'],
                ['value' => 'id']
            );
        }

        $this->command?->info('Normalized real image paths (.webp / .jpg) in database and storage.');
    }
}
