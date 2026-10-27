<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorityManagementController extends Controller
{
    /**
     * Display listing of municipal authorities.
     */
    public function index(): View
    {
        $authorities = Authority::with('district')
            ->withCount('complaints')
            ->orderBy('authority_name')
            ->paginate(15);

        $districts = District::orderBy('district_name')->get();

        return view('admin.authorities.index', compact('authorities', 'districts'));
    }

    /**
     * Store new local authority.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'authority_name' => ['required', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:1000'],
        ]);

        Authority::create($validated);

        return back()->with('success', "Authority '{$validated['authority_name']}' registered successfully.");
    }

    /**
     * Update specified authority.
     */
    public function update(Request $request, Authority $authority): RedirectResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'authority_name' => ['required', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:1000'],
        ]);

        $authority->update($validated);

        return back()->with('success', "Authority '{$authority->authority_name}' updated successfully.");
    }

    /**
     * Delete authority.
     */
    public function destroy(Authority $authority): RedirectResponse
    {
        $name = $authority->authority_name;
        $authority->delete();

        return back()->with('success', "Authority '{$name}' deleted.");
    }
}
