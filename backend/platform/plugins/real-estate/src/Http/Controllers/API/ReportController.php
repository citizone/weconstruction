<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ConsultStatusEnum;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends BaseController
{
    /**
     * Get system statistics and reports overview
     */
    public function index(Request $request): JsonResponse
    {
        $startOfMonth = Carbon::now()->startOfMonth();

        $propertyStats = [
            'total' => Property::query()->count(),
            'active' => Property::query()->where('moderation_status', ModerationStatusEnum::APPROVED)->count(),
            'pending' => Property::query()->where('moderation_status', ModerationStatusEnum::PENDING)->count(),
            'expired' => Property::query()->where('expire_date', '<', Carbon::now())->count(),
        ];

        $projectStats = [
            'total' => Project::query()->count(),
            'featured' => Project::query()->where('is_featured', 1)->count(),
        ];

        $accountStats = [
            'total' => Account::query()->count(),
            'new_this_month' => Account::query()->where('created_at', '>=', $startOfMonth)->count(),
        ];

        $consultStats = [
            'total' => Consult::query()->count(),
            'unread' => Consult::query()->where('status', 'unread')->count(),
        ];

        $recentTransactions = Transaction::query()
            ->with(['account:id,first_name,last_name,email'])
            ->latest('id')
            ->limit(5)
            ->get();

        // 6-month monthly trends
        $monthlyStats = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $key = $month->format('Y-m');
            $label = trans('plugins/real-estate::real-estate.api_messages.month_prefix') . ' ' . $month->format('m/Y');
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $monthlyStats[] = [
                'month' => $key,
                'label' => $label,
                'properties' => Property::query()->whereBetween('created_at', [$start, $end])->count(),
                'consults' => Consult::query()->whereBetween('created_at', [$start, $end])->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'properties' => $propertyStats,
                'projects' => $projectStats,
                'accounts' => $accountStats,
                'consults' => $consultStats,
                'recent_transactions' => $recentTransactions,
                'monthly_trends' => $monthlyStats,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.reports_overview_retrieved'),
        ]);
    }
}

