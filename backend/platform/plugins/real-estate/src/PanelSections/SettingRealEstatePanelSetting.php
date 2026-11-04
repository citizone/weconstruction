<?php

namespace Botble\RealEstate\PanelSections;

use Botble\Base\PanelSections\PanelSection;
use Botble\Base\PanelSections\PanelSectionItem;

class SettingRealEstatePanelSetting extends PanelSection
{
    public function setup(): void
    {
        $this
            ->setId('settings.real_estate')
            ->setTitle(trans('plugins/real-estate::real-estate.name'))
            ->withPriority(1000)
            ->addItems([
                PanelSectionItem::make('settings.real-estate.general_settings')
                    ->setTitle(trans('plugins/real-estate::settings.general.name'))
                    ->withIcon('ti ti-settings')
                    ->withDescription(trans('plugins/real-estate::settings.general.description'))
                    ->withPriority(10)
                    ->withRoute('real-estate.settings.general'),
                PanelSectionItem::make('settings.real-estate.currency_settings')
                    ->setTitle(trans('plugins/real-estate::settings.currencies'))
                    ->withIcon('ti ti-coin')
                    ->withPriority(20)
                    ->withDescription(trans('plugins/real-estate::settings.currency.description'))
                    ->withRoute('real-estate.settings.currencies'),
                PanelSectionItem::make('settings.real-estate.account_settings')
                    ->setTitle(trans('plugins/real-estate::settings.account.name'))
                    ->withIcon('ti ti-user-cog')
                    ->withPriority(30)
                    ->withDescription(trans('plugins/real-estate::settings.account.description'))
                    ->withRoute('real-estate.settings.accounts'),
                PanelSectionItem::make('settings.real-estate.invoice_settings')
                    ->setTitle(trans('plugins/real-estate::settings.invoice.name'))
                    ->withIcon('ti ti-file-invoice')
                    ->withPriority(40)
                    ->withDescription(trans('plugins/real-estate::settings.invoice.description'))
                    ->withRoute('real-estate.settings.invoices'),
                PanelSectionItem::make('settings.real-estate.invoice_template_settings')
                    ->setTitle(trans('plugins/real-estate::settings.invoice_template.name'))
                    ->withIcon('ti ti-list-details')
                    ->withDescription(trans('plugins/real-estate::settings.invoice_template.description'))
                    ->withPriority(50)
                    ->withRoute('real-estate.settings.invoice-template'),
                PanelSectionItem::make('settings.real-estate.webhook_settings')
                    ->setTitle(trans('plugins/real-estate::settings.webhook.name'))
                    ->withIcon('ti ti-webhook')
                    ->withDescription(trans('plugins/real-estate::settings.webhook.description'))
                    ->withPriority(60)
                    ->withRoute('real-estate.settings.webhook'),
                PanelSectionItem::make('settings.real-estate.pages_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.menu.pages_settings'))
                    ->withIcon('ti ti-layout-grid')
                    ->withPriority(68)
                    ->withDescription(trans('plugins/real-estate::real-estate.pages.home_description'))
                    ->withRoute('real-estate.settings.pages'),
                PanelSectionItem::make('settings.real-estate.frontend_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.frontend_settings'))
                    ->withIcon('ti ti-layout-dashboard')
                    ->withPriority(70)
                    ->withDescription(trans('plugins/real-estate::real-estate.frontend_settings_description'))
                    ->withRoute('real-estate.settings.frontend'),
                PanelSectionItem::make('settings.real-estate.seo_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.seo_settings'))
                    ->withIcon('ti ti-seo')
                    ->withPriority(80)
                    ->withDescription(trans('plugins/real-estate::real-estate.seo_settings_description'))
                    ->withRoute('real-estate.settings.seo'),
                PanelSectionItem::make('settings.real-estate.navigation_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.navigation_settings'))
                    ->withIcon('ti ti-menu-2')
                    ->withPriority(90)
                    ->withDescription(trans('plugins/real-estate::real-estate.navigation_settings_description'))
                    ->withRoute('real-estate.settings.navigation'),
                PanelSectionItem::make('settings.real-estate.cost_estimation_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.cost_estimation_settings'))
                    ->withIcon('ti ti-calculator')
                    ->withPriority(100)
                    ->withDescription(trans('plugins/real-estate::real-estate.cost_estimation_settings_description'))
                    ->withRoute('real-estate.settings.cost-estimation'),
                PanelSectionItem::make('settings.real-estate.quotation_settings')
                    ->setTitle(trans('plugins/real-estate::real-estate.quotation_settings'))
                    ->withIcon('ti ti-file-invoice')
                    ->withPriority(105)
                    ->withDescription(trans('plugins/real-estate::real-estate.quotation_settings_description'))
                    ->withRoute('real-estate.settings.quotation'),
            ]);
    }
}
