<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComplaintCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryManagementController extends Controller
{
    /**
     * Display listing of complaint categories.
     */
    public function index(): View
    {
        $categories = ComplaintCategory::withCount('complaints')
            ->orderBy('category_name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Store new complaint category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:255', 'unique:complaint_categories,category_name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        ComplaintCategory::create($validated);

        return back()->with('success', "Category '{$validated['category_name']}' created successfully.");
    }

    /**
     * Update specified category.
     */
    public function update(Request $request, ComplaintCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:255', 'unique:complaint_categories,category_name,' . $category->id],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($validated);

        return back()->with('success', "Category updated successfully.");
    }

    /**
     * Remove category.
     */
    public function destroy(ComplaintCategory $category): RedirectResponse
    {
        if ($category->complaints()->exists()) {
            return back()->with('error', "Cannot delete category '{$category->category_name}' because it contains active complaints.");
        }

        $category->delete();

        return back()->with('success', "Category deleted.");
    }
}
