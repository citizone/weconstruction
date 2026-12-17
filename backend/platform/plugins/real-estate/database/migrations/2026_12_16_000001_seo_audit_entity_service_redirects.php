<?php

use Botble\RealEstate\Supports\FrontendPageDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SEO audit fixes (2026-12-16):
 *  1. Unify entity address/hotline/email with the displayed contact info
 *     (only known-old/empty values are replaced; custom values are kept).
 *  4. Rename the CMS service page thi-cong-xay-dung -> xay-nha-tron-goi
 *     so "Xây nhà trọn gói" is visible/editable in the CMS.
 *  3. CMS-managed redirects table + known 301s.
 *  6. Models page canonical -> /mau-nha-dep.
 *
 * Facebook/TikTok links and company_same_as are intentionally NOT
 * touched here; the site owner will add those accounts themselves.
 */
return new class () extends Migration {
    private const ADDRESS = '14B-C Cống Quỳnh, Phường Cầu Ông Lãnh, Tp.HCM';

    private const STREET_ADDRESS = '14B-C Cống Quỳnh, Phường Cầu Ông Lãnh';

    private const HOTLINE = '0961616150';

    private const EMAIL = 'congtywecons@gmail.com';

    private const MAP_IFRAME = 'https://maps.google.com/maps?q=14B-C%20Cong%20Quynh%2C%20Phuong%20Cau%20Ong%20Lanh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed';

    public function up(): void
    {
        $this->createRedirectsTable();
        $this->unifyGeneralSettings();
        $this->unifySettingsTable();
        $this->renameConstructionServicePage();
        $this->fixModelsCanonical();
    }

    public function down(): void
    {
        // Only the redirects table is dropped; entity/page data fixes are
        // content corrections and are not reverted.
        Schema::dropIfExists('weconstruction_redirects');
    }

    private function createRedirectsTable(): void
    {
        if (! Schema::hasTable('weconstruction_redirects')) {
            Schema::create('weconstruction_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('source_path', 500)->unique();
                $table->string('target_url', 1000);
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->boolean('is_active')->default(true)->index();
                $table->string('note', 500)->nullable();
                $table->timestamps();
            });
        }

        // Bảng có sẵn nhưng thiếu cột (migration chạy dở lần trước):
        // bỏ qua seed thay vì QueryException làm migrate fail lặp lại.
        foreach (['source_path', 'target_url', 'status_code', 'is_active', 'note'] as $column) {
            if (! Schema::hasColumn('weconstruction_redirects', $column)) {
                return;
            }
        }

        $now = now();

        foreach ([
            ['/dich-vu/thi-cong-xay-dung', '/dich-vu/xay-nha-tron-goi', 'SEO audit 2026-12-16: đổi slug dịch vụ Xây nhà trọn gói'],
            ['/danh-muc-san-pham', '/mau-nha-dep', 'SEO audit 2026-12-16: gộp URL Mẫu nhà đẹp'],
            ['/san-pham', '/mau-nha-dep', 'SEO audit 2026-12-16: gộp URL Mẫu nhà đẹp'],
        ] as [$source, $target, $note]) {
            DB::table('weconstruction_redirects')->insertOrIgnore([
                'source_path' => $source,
                'target_url' => $target,
                'status_code' => 301,
                'is_active' => true,
                'note' => $note,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Replace a value only when it is empty or a known old default.
     *
     * @param  string[]  $knownOld
     */
    private function replaceKnownOld(mixed $current, array $knownOld, string $new): ?string
    {
        $current = is_string($current) ? trim($current) : $current;

        if ($current === null || $current === '' || in_array($current, $knownOld, true)) {
            return $new;
        }

        return null;
    }

    private function unifyGeneralSettings(): void
    {
        if (! Schema::hasTable('weconstruction_general_settings')) {
            return;
        }

        $replacements = [
            'company_telephone' => [
                ['+84903006985', '0903006985', '+84 903 006 985', '+84 353 34 93 92'],
                '+84961616150',
            ],
            'company_email' => [
                ['info@wecons.vn', 'support@wecons.vn', 'contact@wecons.vn', 'cskh@wecons.vn', 'chanh.pth76@gmail.com'],
                self::EMAIL,
            ],
            'company_street_address' => [
                [
                    'Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh',
                    '14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh, Quận 1',
                    '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh',
                    '148-B Cống Quỳnh, Phường Phạm Ngũ Lão',
                    '148-C Cống Quỳnh, Phường Cầu Ông Lãnh, TP. Hồ Chí Minh',
                    '148-C Cống Quỳnh, Phường Cầu Ông Lãnh',
                    '148-B Cong Quynh, Pham Ngu Lao Ward, District 1, HCMC',
                ],
                self::STREET_ADDRESS,
            ],
            'company_address_locality' => [
                ['Quận 1', 'District 1'],
                'Tp.HCM',
            ],
            'geo_placename' => [
                ['Quận 1, Thành phố Hồ Chí Minh', 'District 1, Ho Chi Minh City'],
                'Phường Cầu Ông Lãnh, Tp.HCM',
            ],
        ];

        $rows = DB::table('weconstruction_general_settings')->get();

        if ($rows->isEmpty()) {
            $insert = [
                'company_telephone' => '+84961616150',
                'company_email' => self::EMAIL,
                'company_street_address' => self::STREET_ADDRESS,
                'company_address_locality' => 'Tp.HCM',
                'company_address_region' => 'Thành phố Hồ Chí Minh',
                'geo_placename' => 'Phường Cầu Ông Lãnh, Tp.HCM',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $columns = Schema::getColumnListing('weconstruction_general_settings');
            DB::table('weconstruction_general_settings')
                ->insert(array_intersect_key($insert, array_flip($columns)));

            return;
        }

        foreach ($rows as $row) {
            $updates = [];

            foreach ($replacements as $column => [$knownOld, $new]) {
                if (! Schema::hasColumn('weconstruction_general_settings', $column)) {
                    continue;
                }

                $replacement = $this->replaceKnownOld($row->{$column} ?? null, $knownOld, $new);

                if ($replacement !== null) {
                    $updates[$column] = $replacement;
                }
            }

            if ($updates !== []) {
                $updates['updated_at'] = now();
                DB::table('weconstruction_general_settings')->where('id', $row->id)->update($updates);
            }
        }
    }

    /** @param array<string, mixed> $values */
    private function updateSettingRow(string $key, array $values): void
    {
        if (Schema::hasColumn('settings', 'updated_at')) {
            $values['updated_at'] = now();
        }

        DB::table('settings')->where('key', $key)->update($values);
    }

    private function unifySettingsTable(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $oldPhones = ['+84903006985', '0903006985', '+84 903 006 985', '+84 353 34 93 92', '0353349392'];
        $oldEmails = ['info@wecons.vn', 'support@wecons.vn', 'contact@wecons.vn', 'cskh@wecons.vn', 'chanh.pth76@gmail.com'];
        $oldAddresses = [
            'Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh',
            '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh',
            '148-C Cống Quỳnh, Phường Cầu Ông Lãnh, TP. Hồ Chí Minh',
            '148-B Cong Quynh, Pham Ngu Lao Ward, District 1, HCMC',
            'Collins Street West, Victoria 8007, Australia.',
        ];

        $map = [
            'weconstruction_hotline' => [$oldPhones, self::HOTLINE],
            'hotline' => [$oldPhones, self::HOTLINE],
            'weconstruction_phone_secondary' => [$oldPhones, self::HOTLINE],
            'phone_secondary' => [$oldPhones, self::HOTLINE],
            'weconstruction_contact_email' => [$oldEmails, self::EMAIL],
            'contact_email' => [$oldEmails, self::EMAIL],
            'weconstruction_email_support' => [$oldEmails, self::EMAIL],
            'email_support' => [$oldEmails, self::EMAIL],
            'weconstruction_address' => [$oldAddresses, self::ADDRESS],
            'address' => [$oldAddresses, self::ADDRESS],
            'weconstruction_social_zalo' => [['https://zalo.me/0903006985', 'https://zalo.me/+84903006985'], 'https://zalo.me/' . self::HOTLINE],
            'social_zalo' => [['https://zalo.me/0903006985', 'https://zalo.me/+84903006985'], 'https://zalo.me/' . self::HOTLINE],
            // NOTE: social_facebook / social_tiktok are intentionally
            // left untouched (owner adds the real accounts later).
        ];

        foreach ($map as $key => [$knownOld, $new]) {
            $row = DB::table('settings')->where('key', $key)->first();

            if (! $row) {
                continue;
            }

            $replacement = $this->replaceKnownOld($row->value ?? null, $knownOld, $new);

            if ($replacement !== null) {
                $this->updateSettingRow($key, ['value' => $replacement]);
            }
        }

        // Maps embed: only replace known-old/empty values (q=148-B/148-C),
        // never a custom embed URL the admin pasted.
        foreach (['weconstruction_map_iframe', 'map_iframe'] as $key) {
            $row = DB::table('settings')->where('key', $key)->first();

            if (! $row) {
                continue;
            }

            $value = trim((string) ($row->value ?? ''));

            if ($value === '' || str_contains($value, '148-B') || str_contains($value, '148-C')
                || str_contains($value, '148%2DB') || str_contains($value, '148%2DC')) {
                $this->updateSettingRow($key, ['value' => self::MAP_IFRAME]);
            }
        }

        $this->updateServiceHighlightsSetting();
        $this->updateNavigationSettings();
    }

    private function updateServiceHighlightsSetting(): void
    {
        $row = DB::table('settings')->where('key', 'weconstruction_service_highlights_json')->first();

        if (! $row || ! $row->value) {
            return;
        }

        $services = json_decode((string) $row->value, true);

        if (! is_array($services)) {
            return;
        }

        $changed = false;

        foreach ($services as $index => $service) {
            if (is_array($service) && ($service['slug'] ?? null) === 'thi-cong-xay-dung') {
                $services[$index]['slug'] = 'xay-nha-tron-goi';
                $changed = true;
            }
        }

        if ($changed) {
            $this->updateSettingRow('weconstruction_service_highlights_json', [
                'value' => json_encode($services, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }

    private function updateNavigationSettings(): void
    {
        $keys = [
            'weconstruction_header_nav_json',
            'header_nav_json',
            'weconstruction_footer_explore_links_json',
            'footer_explore_json',
            'weconstruction_footer_services_links_json',
            'footer_services_json',
        ];

        foreach ($keys as $key) {
            $row = DB::table('settings')->where('key', $key)->first();

            if (! $row || ! $row->value) {
                continue;
            }

            $items = json_decode((string) $row->value, true);

            if (! is_array($items)) {
                continue;
            }

            $changed = false;
            $walk = function (array $items) use (&$walk, &$changed): array {
                foreach ($items as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    foreach (['url', 'pageHref', 'href', 'link'] as $urlKey) {
                        if (($item[$urlKey] ?? null) === '/danh-muc-san-pham') {
                            $items[$index][$urlKey] = '/mau-nha-dep';
                            $changed = true;

                            if (($item['label'] ?? null) === 'Sản phẩm') {
                                $items[$index]['label'] = 'Mẫu nhà đẹp';
                            }
                        }
                    }

                    $items[$index] = $walk($items[$index]);
                }

                return $items;
            };

            $items = $walk($items);

            if ($changed) {
                $this->updateSettingRow($key, [
                    'value' => json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
        }
    }

    private function renameConstructionServicePage(): void
    {
        if (! Schema::hasTable('frontend_pages')) {
            return;
        }

        $old = DB::table('frontend_pages')->where('slug', 'service-thi-cong-xay-dung')->first();
        $target = DB::table('frontend_pages')->where('slug', 'service-xay-nha-tron-goi')->first();

        if (! $old && ! $target) {
            // Neither page exists: create the CMS page so it can be
            // optimized in admin (sections seeded from defaults).
            $pageData = [
                'slug' => 'service-xay-nha-tron-goi',
                'name' => 'Xây nhà trọn gói',
                'status' => 'published',
                'seo' => json_encode([
                    'title' => 'Xây nhà trọn gói | WECONS',
                    'description' => '',
                    'canonical_url' => '/dich-vu/xay-nha-tron-goi',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('frontend_pages', 'page_type')) {
                $pageData['page_type'] = 'service';
            }

            $pageId = DB::table('frontend_pages')->insertGetId($pageData);

            if (Schema::hasTable('frontend_page_sections')) {
                foreach (FrontendPageDefaults::serviceDetailSections([
                    'title' => 'Xây nhà trọn gói',
                    'slug' => 'xay-nha-tron-goi',
                ]) as $section) {
                    DB::table('frontend_page_sections')->insertOrIgnore([
                        ...$section,
                        'page_id' => $pageId,
                        'content' => json_encode($section['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return;
        }

        $page = $target ?: $old;

        $seo = is_string($page->seo ?? null) ? json_decode($page->seo, true) : ($page->seo ?? []);
        $seo = is_array($seo) ? $seo : [];
        $seo['canonical_url'] = '/dich-vu/xay-nha-tron-goi';

        $updates = [
            'slug' => 'service-xay-nha-tron-goi',
            'name' => 'Xây nhà trọn gói',
            'status' => 'published',
            'seo' => json_encode($seo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('frontend_pages', 'page_type')) {
            $updates['page_type'] = 'service';
        }

        $updates = array_intersect_key($updates, array_flip(Schema::getColumnListing('frontend_pages')));
        DB::table('frontend_pages')->where('id', $page->id)->update($updates);

        if ($old && $target) {
            // Both existed: keep the target page published and retire the
            // legacy duplicate to draft (content preserved, not deleted).
            DB::table('frontend_pages')->where('id', $old->id)->update([
                'status' => 'draft',
                'updated_at' => now(),
            ]);
        }
    }

    private function fixModelsCanonical(): void
    {
        if (! Schema::hasTable('frontend_pages')) {
            return;
        }

        $page = DB::table('frontend_pages')->where('slug', 'models')->first();

        if (! $page) {
            return;
        }

        $seo = is_string($page->seo ?? null) ? json_decode($page->seo, true) : ($page->seo ?? []);
        $seo = is_array($seo) ? $seo : [];
        $canonical = trim((string) ($seo['canonical_url'] ?? ''));

        if (in_array($canonical, ['', '/danh-muc-san-pham', '/mau-nha', '/san-pham'], true)) {
            $seo['canonical_url'] = '/mau-nha-dep';

            DB::table('frontend_pages')->where('id', $page->id)->update([
                'seo' => json_encode($seo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
        }
    }
};
