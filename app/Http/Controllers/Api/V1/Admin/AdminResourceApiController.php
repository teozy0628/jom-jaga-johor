<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\TouristAttraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminResourceApiController extends Controller
{
    /**
     * Return all attractions, authorities, categories, and districts with counts for admin CRUD.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'districts' => District::orderBy('district_name')->get(['id', 'district_name']),
            'attractions' => TouristAttraction::with('district:id,district_name')
                ->withCount('complaints')
                ->orderBy('attraction_name')
                ->get(),
            'authorities' => Authority::with('district:id,district_name')
                ->withCount('complaints')
                ->orderBy('authority_name')
                ->get(),
            'categories' => ComplaintCategory::withCount('complaints')
                ->orderBy('category_name')
                ->get(),
        ]);
    }

    public function storeAttraction(Request $request): JsonResponse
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

        $attraction = TouristAttraction::create($validated)->load('district:id,district_name');

        return response()->json([
            'status' => 'ok',
            'message' => "Attraction '{$attraction->attraction_name}' created.",
            'data' => $attraction,
        ], 201);
    }

    public function updateAttraction(Request $request, TouristAttraction $attraction): JsonResponse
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

        return response()->json([
            'status' => 'ok',
            'message' => "Attraction '{$attraction->attraction_name}' updated.",
            'data' => $attraction->fresh('district:id,district_name'),
        ]);
    }

    public function destroyAttraction(TouristAttraction $attraction): JsonResponse
    {
        $name = $attraction->attraction_name;
        $attraction->delete();

        return response()->json(['status' => 'ok', 'message' => "Attraction '{$name}' deleted."]);
    }

    public function storeAuthority(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'authority_name' => ['required', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:1000'],
        ]);

        $authority = Authority::create($validated)->load('district:id,district_name');

        return response()->json([
            'status' => 'ok',
            'message' => "Authority '{$authority->authority_name}' created.",
            'data' => $authority,
        ], 201);
    }

    public function updateAuthority(Request $request, Authority $authority): JsonResponse
    {
        $validated = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'authority_name' => ['required', 'string', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:1000'],
        ]);

        $authority->update($validated);

        return response()->json([
            'status' => 'ok',
            'message' => "Authority '{$authority->authority_name}' updated.",
            'data' => $authority->fresh('district:id,district_name'),
        ]);
    }

    public function destroyAuthority(Authority $authority): JsonResponse
    {
        $name = $authority->authority_name;
        $authority->delete();

        return response()->json(['status' => 'ok', 'message' => "Authority '{$name}' deleted."]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:255', 'unique:complaint_categories,category_name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = ComplaintCategory::create($validated);

        return response()->json([
            'status' => 'ok',
            'message' => "Category '{$category->category_name}' created.",
            'data' => $category,
        ], 201);
    }

    public function updateCategory(Request $request, ComplaintCategory $category): JsonResponse
    {
        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:255', 'unique:complaint_categories,category_name,' . $category->id],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($validated);

        return response()->json([
            'status' => 'ok',
            'message' => 'Category updated.',
            'data' => $category->fresh(),
        ]);
    }

    public function destroyCategory(ComplaintCategory $category): JsonResponse
    {
        if ($category->complaints()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => "Cannot delete '{$category->category_name}' because it has active complaints.",
            ], 422);
        }

        $category->delete();

        return response()->json(['status' => 'ok', 'message' => 'Category deleted.']);
    }
}
