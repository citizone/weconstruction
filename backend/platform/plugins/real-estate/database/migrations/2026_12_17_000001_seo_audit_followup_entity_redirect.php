<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-up to the 2026-12-16 SEO audit migration, from the live check
 * on the morning of 2026-12-17:
 *
 *  1. /mau-nha-dep still emitted the old entity address
 *     ("Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh, Quận 1, ...")
 *     in its schema while the footer already showed the displayed
 *     address. The first migration only replaced exact known-old
 *     strings, so a longer stored variant survived. This replaces any
 *     stored address value still containing an old marker
 *     (Nguyễn Cư Trinh / 148-B / 148-C) with the displayed address.
 *     Values without those markers (genuine custom edits) are kept.
 *
 *  2. Re-assert the canonical house-model 301 rows as active, in case the
 *     seeded row was edited/disabled before the frontend middleware
 *     safety net shipped.
 *
 * Facebook/TikTok links and company_same_as remain untouched.
 */
return new class () extends Migration {
    private const ADDRESS = '14B-C Cống Quỳnh, Phường Cầu Ông Lãnh, Tp.HCM';

    private const STREET_ADDRESS = '14B-C Cống Quỳnh, Phường Cầu Ông Lãnh';

    private const OLD_MARKERS = ['Nguyễn Cư Trinh', '148-B', '148-C'];

    public function up(): void
    {
        $this->fixGeneralSettingsAddress();
        $this->fixSettingsAddress();
        $this->reassertCanonicalRedirects();
    }

    public function down(): void
    {
        // Content corrections; not reverted.
    }

    private function containsOldMarker(mixed $value): bool
    {
        if (! is_string($value) || trim($value) === '') {
            return false;
        }

        foreach (self::OLD_MARKERS as $marker) {
            if (str_contains($value, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function fixGeneralSettingsAddress(): void
    {
        if (! Schema::hasTable('weconstruction_general_settings')) {
            return;
        }

        foreach (DB::table('weconstruction_general_settings')->get() as $row) {
            $updates = [];

            if (Schema::hasColumn('weconstruction_general_settings', 'company_street_address')
                && $this->containsOldMarker($row->company_street_address ?? null)) {
                $updates['company_street_address'] = self::STREET_ADDRESS;
            }

            if (Schema::hasColumn('weconstruction_general_settings', 'company_address_locality')
                && in_array(trim((string) ($row->company_address_locality ?? '')), ['Quận 1', 'District 1'], true)) {
                $updates['company_address_locality'] = 'Tp.HCM';
            }

            if (Schema::hasColumn('weconstruction_general_settings', 'geo_placename')
                && $this->containsOldMarker($row->geo_placename ?? null)) {
                $updates['geo_placename'] = 'Phường Cầu Ông Lãnh, Tp.HCM';
            }

            if ($updates !== []) {
                $updates['updated_at'] = now();
                DB::table('weconstruction_general_settings')->where('id', $row->id)->update($updates);
            }
        }
    }

    private function fixSettingsAddress(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        foreach (['weconstruction_address', 'address'] as $key) {
            $row = DB::table('settings')->where('key', $key)->first();

            if ($row && $this->containsOldMarker($row->value ?? null)) {
                DB::table('settings')->where('key', $key)->update([
                    'value' => self::ADDRESS,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function reassertCanonicalRedirects(): void
    {
        if (! Schema::hasTable('weconstruction_redirects')) {
            return;
        }

        $now = now();

        foreach ([
            ['/danh-muc-san-pham', '/mau-nha-dep'],
            ['/san-pham', '/mau-nha-dep'],
        ] as [$source, $target]) {
            DB::table('weconstruction_redirects')->updateOrInsert(
                ['source_path' => $source],
                [
                    'target_url' => $target,
                    'status_code' => 301,
                    'is_active' => true,
                    'updated_at' => $now,
                ]
            );
        }
    }
};
