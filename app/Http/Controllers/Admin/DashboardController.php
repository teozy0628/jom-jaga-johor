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
            'sla_overdue' => Complaint::slaOverdue()->count(),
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

        // 5. Johor-Wide GIS Hotspot Map Points (all geolocated complaints)
        $mapComplaints = Complaint::with(['category', 'attraction.district', 'authority'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('created_at')
            ->get()
            ->map(function (Complaint $c) {
                return [
                    'id' => $c->id,
                    'complaint_no' => $c->complaint_no,
                    'status' => $c->status,
                    'ai_priority' => $c->ai_priority ?? 'Medium',
                    'is_sla_overdue' => $c->isSlaBreached(),
                    'overdue_hours' => $c->sla_overdue_hours,
                    'category' => $c->category?->category_name ?? 'General',
                    'attraction' => $c->attraction?->attraction_name,
                    'district' => $c->attraction?->district?->district_name ?? $c->authority?->district?->district_name ?? 'Johor',
                    'authority' => $c->authority?->authority_name ?? 'Unassigned',
                    'location' => $c->location,
                    'latitude' => (float) $c->latitude,
                    'longitude' => (float) $c->longitude,
                    'created_at' => $c->created_at?->format('d M Y, H:i'),
                    'show_url' => route('admin.complaints.show', $c),
                    'is_duplicate' => $c->isDuplicate(),
                ];
            })
            ->values();

        // 6. Recent Complaints Requiring Immediate Triage
        $recentComplaints = Complaint::with(['user', 'category', 'attraction', 'authority', 'parentComplaint'])
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'kpis',
            'categoryChart',
            'trendChart',
            'districtChart',
            'mapComplaints',
            'recentComplaints'
        ));
    }
}
