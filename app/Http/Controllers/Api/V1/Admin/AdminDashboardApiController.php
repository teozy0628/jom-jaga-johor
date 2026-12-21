<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDashboardApiController extends Controller
{
    /**
     * Return KPIs, category/district breakdowns, monthly trends, and recent queue for Mobile Admin.
     */
    public function index(): JsonResponse
    {
        $total = Complaint::count();
        $resolved = Complaint::where('status', Complaint::STATUS_RESOLVED)->count();

        $kpis = [
            'total' => $total,
            'pending' => Complaint::where('status', Complaint::STATUS_PENDING)->count(),
            'under_review' => Complaint::where('status', Complaint::STATUS_UNDER_REVIEW)->count(),
            'in_progress' => Complaint::where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'resolved' => $resolved,
            'urgent' => Complaint::whereIn('ai_priority', [Complaint::PRIORITY_CRITICAL, Complaint::PRIORITY_HIGH])
                ->where('status', '!=', Complaint::STATUS_RESOLVED)
                ->count(),
            'sla_overdue' => Complaint::slaOverdue()->count(),
            'ai_triaged' => Complaint::whereNotNull('ai_triaged_at')->count(),
            'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 1) : 0,
            'attractions' => TouristAttraction::count(),
            'authorities' => Authority::count(),
            'districts' => District::count(),
        ];

        $categoryBreakdown = ComplaintCategory::withCount('complaints')
            ->orderByDesc('complaints_count')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->category_name,
                'count' => $c->complaints_count,
                'percentage' => $total > 0 ? round(($c->complaints_count / $total) * 100, 1) : 0,
            ])->values();

        $districtBreakdown = District::withCount('complaints')
            ->orderByDesc('complaints_count')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->district_name,
                'count' => $d->complaints_count,
            ])->values();

        $monthlyTrends = DB::table('complaints')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, DATE_FORMAT(created_at, '%b %Y') as label, COUNT(*) as received, SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved")
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('month_key', 'label')
            ->orderBy('month_key', 'asc')
            ->get();

        $mapComplaints = Complaint::with(['category', 'attraction.district', 'authority'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('created_at')
            ->get()
            ->map(fn (Complaint $c) => [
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
                'is_duplicate' => $c->isDuplicate(),
                'created_at' => $c->created_at?->format('d M Y, H:i'),
            ])
            ->values();

        $recent = Complaint::with(['user', 'category', 'attraction.district', 'authority.district', 'parentComplaint', 'evidence.uploader'])
            ->latest('created_at')
            ->take(8)
            ->get();

        return response()->json([
            'status' => 'ok',
            'kpis' => $kpis,
            'category_breakdown' => $categoryBreakdown,
            'district_breakdown' => $districtBreakdown,
            'monthly_trends' => $monthlyTrends,
            'map_complaints' => $mapComplaints,
            'recent_complaints' => ComplaintResource::collection($recent),
        ]);
    }
}
