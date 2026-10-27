<?php

namespace App\Http\Controllers;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display public landing page.
     */
    public function index(): View
    {
        $stats = [
            'total_complaints' => Complaint::count(),
            'resolved_complaints' => Complaint::where('status', Complaint::STATUS_RESOLVED)->count(),
            'in_progress' => Complaint::where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'attractions_count' => TouristAttraction::count(),
            'districts_count' => District::count(),
            'authorities_count' => Authority::count(),
        ];

        $featuredAttractions = TouristAttraction::with('district')
            ->inRandomOrder()
            ->take(6)
            ->get();

        $recentResolved = Complaint::with(['attraction', 'category'])
            ->where('status', Complaint::STATUS_RESOLVED)
            ->latest('updated_at')
            ->take(3)
            ->get();

        return view('home', compact('stats', 'featuredAttractions', 'recentResolved'));
    }
}
