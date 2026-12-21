<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Services\AI\ComplaintTriageService;
use App\Services\ComplaintSubmissionService;
use App\Services\DuplicateComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplaintApiController extends Controller
{
    public function __construct(
        private readonly ComplaintTriageService $triageService,
        private readonly ComplaintSubmissionService $submissionService,
        private readonly DuplicateComplaintService $duplicateService
    ) {}

    /**
     * List authenticated user's submitted complaints and status counters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Complaint::with([
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence.uploader',
        ])->withCount('duplicates')->where('user_id', $user->id);

        if ($request->filled('status') && in_array($request->status, Complaint::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('complaint_no', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $complaints = $query->latest()->paginate(15);

        $stats = [
            'total' => Complaint::where('user_id', $user->id)->count(),
            'pending' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_PENDING)->count(),
            'under_review' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_UNDER_REVIEW)->count(),
            'in_progress' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'resolved' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_RESOLVED)->count(),
        ];

        return response()->json([
            'status' => 'ok',
            'stats' => $stats,
            'data' => ComplaintResource::collection($complaints->items()),
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    /**
     * Real-time AI preview endpoint for mobile app before submission.
     */
    public function analyzeWithAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'min:5', 'max:3000'],
            'location' => ['nullable', 'string', 'max:255'],
            'attraction_id' => ['nullable', 'exists:tourist_attractions,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => $this->triageService->analyze($validated),
        ]);
    }

    /**
     * Real-time 48h / 100m duplicate complaint lookup for mobile submission form.
     */
    public function checkDuplicates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'category_id' => ['nullable', 'exists:complaint_categories,id'],
            'description' => ['nullable', 'string', 'max:3000'],
            'location' => ['nullable', 'string', 'max:255'],
            'attraction_id' => ['nullable', 'exists:tourist_attractions,id'],
        ]);

        $categoryId = $validated['category_id'] ?? null;

        if (! $categoryId && ! empty($validated['description']) && mb_strlen(trim($validated['description'])) >= 5) {
            $triage = $this->triageService->analyze($validated);
            $categoryId = $triage['category_id'] ?? null;
        }

        if (! $categoryId) {
            return response()->json(['status' => 'ok', 'found' => false, 'master' => null]);
        }

        $match = $this->duplicateService->findNearbyDuplicate(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (int) $categoryId
        );

        if (! $match) {
            return response()->json(['status' => 'ok', 'found' => false, 'master' => null]);
        }

        $master = $match['master'];

        return response()->json([
            'status' => 'ok',
            'found' => true,
            'master' => [
                'id' => $master->id,
                'complaint_no' => $master->complaint_no,
                'status' => $master->status,
                'location' => $master->location,
                'category_name' => $master->category?->category_name,
                'authority_name' => $master->authority?->authority_name,
                'distance_meters' => $match['distance_meters'],
                'created_at_human' => $master->created_at?->diffForHumans(),
            ],
        ]);
    }

    /**
     * Store a new complaint from mobile app (supports multipart photos + AI auto-classification).
     */
    public function store(StoreComplaintRequest $request): JsonResponse
    {
        $result = $this->submissionService->submit(
            $request->user(),
            $request->validated(),
            $request->file('images', []),
            'JJJ Mobile App'
        );

        $duplicate = $result['duplicate'] ?? null;

        return response()->json([
            'status' => 'ok',
            'message' => "Complaint {$result['complaint']->complaint_no} submitted successfully.",
            'duplicate_master' => $duplicate ? [
                'id' => $duplicate['master']->id,
                'complaint_no' => $duplicate['master']->complaint_no,
                'distance_meters' => $duplicate['distance_meters'],
            ] : null,
            'data' => new ComplaintResource($result['complaint']),
        ], 201);
    }

    /**
     * Show detailed complaint timeline and evidence for mobile user.
     */
    public function show(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $complaint->user_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access.',
            ], 403);
        }

        $complaint->load([
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint.afterEvidence.uploader',
            'duplicates.user',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence.uploader',
            'statusHistories.updater',
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => new ComplaintResource($complaint),
        ]);
    }

    /**
     * Public case tracking lookup by complaint reference number (e.g. CMP-2026-0001).
     */
    public function track(string $complaintNo): JsonResponse
    {
        $complaint = Complaint::with([
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint.afterEvidence.uploader',
            'duplicates.user',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence.uploader',
            'statusHistories.updater',
        ])->where('complaint_no', strtoupper(trim($complaintNo)))->first();

        if (! $complaint) {
            return response()->json([
                'status' => 'error',
                'message' => "No complaint found for reference '{$complaintNo}'.",
            ], 404);
        }

        return response()->json([
            'status' => 'ok',
            'data' => new ComplaintResource($complaint),
        ]);
    }
}
