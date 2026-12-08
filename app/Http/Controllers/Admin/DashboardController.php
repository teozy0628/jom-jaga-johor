<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display administrative analytics and KPI dashboard.
     */
    public function index(): View
    {
        // 1. High-Level KPI Counts
        $kpis = [
            'total' => Complaint::count(),
            'pending' => Complaint::where('status', Complaint::STATUS_PENDING)->count(),
            'under_review' => Complaint::where('status', Complaint::STATUS_UNDER_REVIEW)->count(),
            'in_progress' => Complaint::where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'resolved' => Complaint::where('status', Complaint::STATUS_RESOLVED)->count(),
            'urgent' => Complaint::whereIn('ai_priority', [Complaint::PRIORITY_CRITICAL, Complaint::PRIORITY_HIGH])
                ->where('status', '!=', Complaint::STATUS_RESOLVED)
                ->count(),
            'ai_triaged' => Complaint::whereNotNull('ai_triaged_at')->count(),
            'attractions' => TouristAttraction::count(),
            'authorities' => Authority::count(),
            'districts' => District::count(),
        ];

        // Resolution Rate calculation
        $kpis['resolution_rate'] = $kpis['total'] > 0
            ? round(($kpis['resolved'] / $kpis['total']) * 100, 1)
            : 0;

        // 2. Category Breakdown for Doughnut Chart
        $categoriesData = ComplaintCategory::withCount('complaints')
            ->orderByDesc('complaints_count')
            ->get();

        $categoryChart = [
            'labels' => $categoriesData->pluck('category_name')->toArray(),
            'data' => $categoriesData->pluck('complaints_count')->toArray(),
            'colors' => [
                '#DA291C', // Johor Red
                '#002B7F', // Johor Blue
                '#F59E0B', // Amber
                '#10B981', // Emerald
                '#8B5CF6', // Purple
                '#6B7280', // Gray
            ],
        ];

        // 3. Monthly Inflow & Resolution Trends (Last 6 Months)
        $monthlyTrends = DB::table('complaints')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, DATE_FORMAT(created_at, '%b %Y') as month_label, COUNT(*) as total_received, SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as total_resolved")
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('month_key', 'month_label')
            ->orderBy('month_key', 'asc')
            ->get();

        // If no records in range, populate with past 6 months structure
        if ($monthlyTrends->isEmpty()) {
            $trendLabels = [];
            $trendReceived = [];
            $trendResolved = [];
            for ($i = 5; $i >= 0; $i--) {
                $m = now()->subMonths($i);
                $trendLabels[] = $m->format('b Y');
                $trendReceived[] = 0;
                $trendResolved[] = 0;
            }
        } else {
            $trendLabels = $monthlyTrends->pluck('month_label')->toArray();
            $trendReceived = $monthlyTrends->pluck('total_received')->toArray();
            $trendResolved = $monthlyTrends->pluck('total_resolved')->toArray();
        }

        $trendChart = [
            'labels' => $trendLabels,
            'received' => $trendReceived,
            'resolved' => $trendResolved,
        ];

        // 4. District Breakdown Chart
        $districtBreakdown = District::withCount('complaints')
            ->orderByDesc('complaints_count')
            ->get();

        $districtChart = [
            'labels' => $districtBreakdown->pluck('district_name')->toArray(),
            'data' => $districtBreakdown->pluck('complaints_count')->toArray(),
        ];

        // 5. Recent Complaints Requiring Immediate Triage
        $recentComplaints = Complaint::with(['user', 'category', 'attraction', 'authority'])
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'kpis',
            'categoryChart',
            'trendChart',
            'districtChart',
            'recentComplaints'
        ));
    }
}
