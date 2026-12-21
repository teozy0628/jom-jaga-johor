<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttractionManagementController extends Controller
{
    /**
     * Display a listing of tourist attractions.
     */
    public function index(Request $request): View
    {
        $query = TouristAttraction::with(['district'])->withCount('complaints');

        if ($request->filled('district_id')) {
            $query->where('district_id', $request->integer('district_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('attraction_name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $attractions = $query->orderBy('attraction_name')->paginate(15)->withQueryString();
        $districts = District::orderBy('district_name')->get();

        return view('admin.attractions.index', compact('attractions', 'districts'));
    }

    /**
     * Store a newly created tourist attraction.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'attraction_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        TouristAttraction::create($validated);

        return back()->with('success', "Attraction '{$validated['attraction_name']}' created successfully.");
    }

    /**
     * Update the specified tourist attraction.
     */
    public function update(Request $request, TouristAttraction $attraction): RedirectResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'attraction_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        $attraction->update($validated);

        return back()->with('success', "Attraction '{$attraction->attraction_name}' updated successfully.");
    }

    /**
     * Remove the specified tourist attraction.
     */
    public function destroy(TouristAttraction $attraction): RedirectResponse
    {
        $name = $attraction->attraction_name;
        $attraction->delete();

        return back()->with('success', "Attraction '{$name}' removed.");
    }
}
