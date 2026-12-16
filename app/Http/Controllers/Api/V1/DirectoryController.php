<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    /**
     * Public API health probe.
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
        ]);
    }

    /**
     * Bootstrap payload for mobile app (districts, categories, authorities, and public KPIs).
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'stats' => [
                'total_complaints' => Complaint::count(),
                'resolved_complaints' => Complaint::where('status', Complaint::STATUS_RESOLVED)->count(),
                'in_progress' => Complaint::where('status', Complaint::STATUS_IN_PROGRESS)->count(),
                'attractions_count' => TouristAttraction::count(),
                'districts_count' => District::count(),
            ],
            'districts' => District::orderBy('district_name')->get(['id', 'district_name']),
            'categories' => ComplaintCategory::orderBy('category_name')->get(['id', 'category_name', 'description']),
            'authorities' => Authority::with('district:id,district_name')
                ->orderBy('authority_name')
                ->get(['id', 'district_id', 'authority_name', 'contact_info']),
            'featured_attractions' => TouristAttraction::with('district:id,district_name')
                ->inRandomOrder()
                ->take(6)
                ->get(),
        ]);
    }

    /**
     * List Johor tourist attractions with optional district & keyword filters.
     */
    public function attractions(Request $request): JsonResponse
    {
        $query = TouristAttraction::with('district:id,district_name')->withCount('complaints');

        if ($request->filled('district_id')) {
            $query->where('district_id', $request->integer('district_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('attraction_name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $attractions = $query->orderBy('attraction_name')->paginate(15);

        return response()->json([
            'status' => 'ok',
            'data' => $attractions->items(),
            'meta' => [
                'current_page' => $attractions->currentPage(),
                'last_page' => $attractions->lastPage(),
                'total' => $attractions->total(),
            ],
        ]);
    }

    /**
     * Show single attraction detail with governing local councils.
     */
    public function showAttraction(TouristAttraction $attraction): JsonResponse
    {
        $attraction->load(['district.authorities']);

        return response()->json([
            'status' => 'ok',
            'data' => $attraction,
        ]);
    }
}
