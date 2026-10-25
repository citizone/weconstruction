<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Botble\Base\Facades\DashboardMenu::beforeRetrieving(function (): void {
            \Botble\Base\Facades\DashboardMenu::make()
                ->registerItem([
                    'id' => 'cms-core-frontend-settings',
                    'priority' => 15,
                    'parent_id' => null,
                    'name' => 'Cấu hình Frontend',
                    'icon' => 'ti ti-device-desktop',
                    'url' => fn () => route('settings.frontend'),
                    'permissions' => ['settings.options'],
                ]);
        });

        if (class_exists(\Botble\Base\Facades\PanelSectionManager::class) && class_exists(\Botble\Setting\PanelSections\SettingCommonPanelSection::class)) {
            \Botble\Base\Facades\PanelSectionManager::default()->registerItem(
                \Botble\Setting\PanelSections\SettingCommonPanelSection::class,
                fn () => \Botble\Base\PanelSections\PanelSectionItem::make('frontend_settings')
                    ->setTitle('Cấu hình Frontend')
                    ->withIcon('ti ti-device-desktop')
                    ->withDescription('Cấu hình hotline, Zalo, Facebook, Header, Footer, Logo, Menu, Text & Banner')
                    ->withPriority(5)
                    ->withRoute('settings.frontend')
                    ->withPermission('settings.options')
            );
        }
    }

}
