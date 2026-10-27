<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttractionDirectoryController extends Controller
{
    /**
     * Display tourist attractions directory across Johor.
     */
    public function index(Request $request): View
    {
        $districts = District::orderBy('district_name')->get();

        $query = TouristAttraction::with(['district', 'complaints']);

        if ($request->filled('district')) {
            $query->where('district_id', $request->integer('district'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('attraction_name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $attractions = $query->orderBy('attraction_name')->paginate(9)->withQueryString();

        return view('attractions.index', compact('attractions', 'districts'));
    }

    /**
     * Display single tourist attraction details.
     */
    public function show(TouristAttraction $attraction): View
    {
        $attraction->load(['district.authorities', 'complaints' => function ($q) {
            $q->latest()->take(5);
        }]);

        return view('attractions.show', compact('attraction'));
    }
}
