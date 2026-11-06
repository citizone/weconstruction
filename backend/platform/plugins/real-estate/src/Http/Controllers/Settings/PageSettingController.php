<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Models\WeconstructionGeneralSetting;
use Illuminate\Http\Request;

class PageSettingController extends BaseSettingController
{
    protected array $allowedPages = [
        'home',
        'about',
        'services',
        'models',
        'blogs',
        'contact',
        'general',
        'analytics',
    ];

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.menu.pages_settings'), route('real-estate.settings.pages', ['page' => 'home']));
    }

    public function edit(string $page = 'home')
    {
        if (! in_array($page, $this->allowedPages, true)) {
            $page = 'home';
        }

        $pageTitle = trans("plugins/real-estate::real-estate.pages.{$page}");
        $this->pageTitle($pageTitle);

        $this->breadcrumb()->add($pageTitle);

        return view('plugins/real-estate::settings.page-setting', [
            'currentPage' => $page,
            'allowedPages' => $this->allowedPages,
            'generalSettings' => WeconstructionGeneralSetting::getSettings(),
        ]);
    }

    public function update(Request $request, string $page)
    {
        if (! in_array($page, $this->allowedPages, true)) {
            $page = 'home';
        }

        $data = $request->except(['_token', '_method']);

        if ($page === 'home' && $request->filled('weconstruction_hero_video_media_path')) {
            $data['weconstruction_hero_video_url'] = RvMedia::url($request->input('weconstruction_hero_video_media_path'));
        }

        // Format and clean JSON repeaters if present in request
        if ($request->has('metrics') && is_array($request->input('metrics'))) {
            $metrics = [];
            foreach ($request->input('metrics') as $item) {
                $val = trim((string) ($item['value'] ?? ''));
                $lbl = trim((string) ($item['label'] ?? ''));
                if ($val !== '' || $lbl !== '') {
                    $metrics[] = ['value' => $val, 'label' => $lbl];
                }
            }
            $data['weconstruction_metrics_json'] = json_encode(
                $metrics,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            unset($data['metrics']);
        }

        if ($request->has('home_values') && is_array($request->input('home_values'))) {
            $values = [];
            foreach ($request->input('home_values') as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                $subtitle = trim((string) ($item['subtitle'] ?? ''));
                $desc = trim((string) ($item['description'] ?? ''));
                if ($title !== '') {
                    $values[] = ['title' => $title, 'subtitle' => $subtitle, 'description' => $desc];
                }
            }
            $data['weconstruction_home_values_json'] = json_encode(
                $values,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            unset($data['home_values']);
        }

        if ($request->has('service_highlights') && is_array($request->input('service_highlights'))) {
            $services = [];
            foreach ($request->input('service_highlights') as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title !== '') {
                    $services[] = [
                        'title' => $title,
                        'description' => trim((string) ($item['description'] ?? '')),
                        'icon' => trim((string) ($item['icon'] ?? '')),
                        'slug' => trim((string) ($item['slug'] ?? '')),
                    ];
                }
            }
            $data['weconstruction_service_highlights_json'] = json_encode(
                $services,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            unset($data['service_highlights']);
        }

        if ($request->has('process_steps') && is_array($request->input('process_steps'))) {
            $steps = [];
            foreach ($request->input('process_steps') as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                $step = trim((string) ($item['step'] ?? ''));
                if ($title !== '' || $step !== '') {
                    $steps[] = [
                        'step' => $step,
                        'title' => $title,
                        'description' => trim((string) ($item['description'] ?? '')),
                        'icon' => trim((string) ($item['icon'] ?? '')),
                    ];
                }
            }
            $data['weconstruction_process_steps_json'] = json_encode(
                $steps,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            unset($data['process_steps']);
        }

        if ($request->has('company_values') && is_array($request->input('company_values'))) {
            $cValues = [];
            foreach ($request->input('company_values') as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title !== '') {
                    $cValues[] = [
                        'title' => $title,
                        'description' => trim((string) ($item['description'] ?? '')),
                        'icon' => trim((string) ($item['icon'] ?? '')),
                    ];
                }
            }
            $data['weconstruction_company_values_json'] = json_encode(
                $cValues,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            unset($data['company_values']);
        }

        if ($page === 'general' || $page === 'analytics') {
            if ($request->has('ahrefs_analytics_enabled_present')) {
                $data['ahrefs_analytics_enabled'] = $request->boolean('ahrefs_analytics_enabled');
            } elseif ($request->has('ahrefs_analytics_key')) {
                $data['ahrefs_analytics_enabled'] = $request->has('ahrefs_analytics_enabled') ? 1 : 0;
            }
            WeconstructionGeneralSetting::saveSettings($data);
        }

        return $this->performUpdate($data);
    }
}
