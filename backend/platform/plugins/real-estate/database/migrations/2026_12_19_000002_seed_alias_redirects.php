<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Move the formerly hard-coded alias redirects into the CMS redirects
 * table so every redirect is data-managed and editable in admin.
 * Wildcard rules use a trailing /* on source and target.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('weconstruction_redirects')) {
            return;
        }

        $now = now();
        $rules = [
            ['/projects', '/du-an'], ['/projects/*', '/du-an/*'],
            ['/danh-muc-dich-vu', '/dich-vu'], ['/danh-muc-dich-vu/*', '/dich-vu/*'],
            ['/san-pham', '/mau-nha-dep'], ['/san-pham/*', '/mau-nha-dep/*'],
            ['/danh-muc-san-pham', '/mau-nha-dep'], ['/danh-muc-san-pham/*', '/mau-nha-dep/*'],
            ['/danh-muc-bai-viet', '/tin-tuc'], ['/danh-muc-bai-viet/*', '/tin-tuc/danh-muc/*'],
            ['/tin-tuc-demo', '/bai-viet'],
            ['/blog', '/tin-tuc'], ['/blog/*', '/tin-tuc/*'],
        ];

        foreach ($rules as [$source, $target]) {
            DB::table('weconstruction_redirects')->insertOrIgnore([
                'source_path' => $source,
                'target_url' => $target,
                'status_code' => 301,
                'is_active' => true,
                'note' => 'Auto: alias redirect (moved from hard-coded config)',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('weconstruction_redirects')) {
            DB::table('weconstruction_redirects')
                ->where('note', 'Auto: alias redirect (moved from hard-coded config)')
                ->delete();
        }
    }
};
