<?php

namespace Botble\RealEstate\Http\Controllers;

use Botble\Base\Facades\Assets;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends BaseController
{
    public function index(Request $request)
    {
        $this->pageTitle(trans('plugins/real-estate::reports.name'));

        $this
            ->breadcrumb()
            ->add(trans('plugins/real-estate::reports.name'), \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : url('reports'));

        Assets::addScriptsDirectly([
            'vendor/core/plugins/real-estate/js/reports.js',
        ])
        ->addScripts(['raphael', 'morris'])
        ->addStyles(['morris']);

        // Get statistics with safe fallbacks to prevent 502/500 errors
        $propertyStats = rescue(fn () => $this->getPropertyStatistics(), ['active' => 0, 'pending' => 0, 'expired' => 0, 'total' => 0]);
        $projectStats = rescue(fn () => $this->getProjectStatistics(), ['total' => 0, 'featured' => 0]);
        $accountStats = rescue(fn () => $this->getAccountStatistics(), ['total' => 0, 'new_this_month' => 0]);
        $recentTransactions = rescue(fn () => $this->getRecentTransactions(), collect());
        $propertyByTypeStats = rescue(fn () => $this->getPropertyByTypeStatistics(), []);
        $propertyByLocationStats = rescue(fn () => $this->getPropertyByLocationStatistics(), collect());
        $monthlyPropertyStats = rescue(fn () => $this->getMonthlyPropertyStatistics(), []);

        return view('plugins/real-estate::reports.index', compact(
            'propertyStats',
            'projectStats',
            'accountStats',
            'recentTransactions',
            'propertyByTypeStats',
            'propertyByLocationStats',
            'monthlyPropertyStats'
        ));
    }

    protected function getPropertyStatistics()
    {
        $activeCount = Property::query()->active()->count();
        $pendingCount = Property::query()->where('moderation_status', ModerationStatusEnum::PENDING)->count();
        $expiredCount = Property::query()->expired()->count();
        $totalCount = Property::query()->count();

        return [
            'active' => $activeCount,
            'pending' => $pendingCount,
            'expired' => $expiredCount,
            'total' => $totalCount,
        ];
    }

    protected function getProjectStatistics()
    {
        $totalProjects = Project::query()->count();
        $featuredProjects = Project::query()->where('is_featured', true)->count();

        return [
            'total' => $totalProjects,
            'featured' => $featuredProjects,
        ];
    }

    protected function getAccountStatistics()
    {
        $totalAccounts = Account::query()->count();
        $newAccountsThisMonth = Account::query()
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        return [
            'total' => $totalAccounts,
            'new_this_month' => $newAccountsThisMonth,
        ];
    }

    protected function getRecentTransactions()
    {
        return Transaction::query()
            ->with(['account', 'payment'])->latest()
            ->limit(10)
            ->get();
    }

    protected function getPropertyByTypeStatistics()
    {
        $stats = [];
        foreach (PropertyTypeEnum::labels() as $key => $label) {
            $count = Property::query()->where('type', $key)->count();
            if ($count > 0) {
                $stats[] = [
                    'label' => $label,
                    'value' => $count,
                ];
            }
        }

        return $stats;
    }

    protected function getPropertyByLocationStatistics()
    {
        if (! is_plugin_active('location')) {
            return [];
        }

        try {
            return DB::table('re_properties')
                ->join('cities', 're_properties.city_id', '=', 'cities.id')
                ->select('cities.name', DB::raw('count(*) as total'))
                ->groupBy('cities.name')
                ->orderByDesc('total')
                ->limit(10)
                ->get();
        } catch (\Throwable) {
            return [];
        }
    }

    protected function getMonthlyPropertyStatistics()
    {
        $result = [];
        $currentDate = Carbon::now();
        $startDate = Carbon::now()->startOfYear();

        // Giới hạn an toàn tối đa 12 tháng để tuyệt đối không thể loop vô hạn
        $limit = 12;
        while ($startDate->lte($currentDate) && $limit > 0) {
            $month = $startDate->format('M');
            $year = $startDate->format('Y');

            $result[] = [
                'month' => $month,
                'year' => $year,
                'count' => Property::query()
                    ->whereMonth('created_at', $startDate->month)
                    ->whereYear('created_at', $startDate->year)
                    ->count(),
            ];

            $startDate = $startDate->copy()->addMonth();
            $limit--;
        }

        return $result;
    }
}
