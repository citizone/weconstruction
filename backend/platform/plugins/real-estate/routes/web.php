<?php

use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Route;

Route::group(['namespace' => 'Botble\RealEstate\Http\Controllers', 'middleware' => ['web', 'core']], function (): void {
    $adminPrefix = trim((string) BaseHelper::getAdminPrefix(), '/');
    $interiorDesignPrefix = $adminPrefix ? $adminPrefix . '/interior-design' : 'interior-design';
    $realEstatePrefix = $adminPrefix ? $adminPrefix . '/real-estate' : 'real-estate';

    // Interior Design & Real Estate Administration
    Route::group([
        'prefix' => $interiorDesignPrefix,
        'middleware' => 'auth',
    ], function () use ($interiorDesignPrefix): void {
        Route::get('/', fn () => redirect()->to($interiorDesignPrefix . '/projects'))->name('interior-design.index');

        // 1. Settings
        require __DIR__ . '/admin/settings.php';

        // 2. Catalog (Properties, Projects, Categories, Features, Facilities, Investors)
        require __DIR__ . '/admin/catalog.php';

        // 3. CRM & Leads (Consults, Reviews, Custom Fields)
        require __DIR__ . '/admin/crm.php';

        // 4. Accounts & Memberships (Agents, Unverified, Packages, Coupons)
        require __DIR__ . '/admin/accounts.php';

        // 5. Finance & Analytics (Invoices, Reports)
        require __DIR__ . '/admin/finance.php';

        // 6. Tools & Data Synchronization (Import / Export)
        require __DIR__ . '/admin/tools.php';
    });

    // 7. Legacy URL Redirects
    require __DIR__ . '/admin/redirects.php';
});
