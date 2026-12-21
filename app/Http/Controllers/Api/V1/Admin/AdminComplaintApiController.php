<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use App\Models\Authority;
use App\Models\Complaint;
use App\Services\ComplaintWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminComplaintApiController extends Controller
{
    public function __construct(
        private readonly ComplaintWorkflowService $workflowService
    ) {}

    /**
     * List all complaints with admin filters.
     */
    public function index(Request $request): JsonResponse
    {
        $complaints = $this->buildFilteredQuery($request)
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'ok',
            'sla_overdue_count' => Complaint::slaOverdue()->count(),
            'data' => ComplaintResource::collection($complaints->items()),
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    /**
     * Export filtered complaints as CSV payload for mobile share/download.
     */
    public function exportCsv(Request $request): JsonResponse
    {
        $complaints = $this->buildFilteredQuery($request)
            ->latest('created_at')
            ->take(500)
            ->get();

        $handle = fopen('php://temp', 'r+');
        fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($handle, [
            'Complaint No',
            'Date Lodged',
            'Status',
            'AI Priority',
            'Category',
            'Landmark / Attraction',
            'District',
            'Assigned Authority',
            'SLA Overdue',
            'Location Address',
            'Latitude',
            'Longitude',
            'Reporter Name',
            'Description',
        ]);

        foreach ($complaints as $c) {
            $districtName = $c->attraction?->district?->district_name
                ?? ($c->authority?->district?->district_name ?? 'N/A');

            fputcsv($handle, [
                $c->complaint_no,
                $c->created_at?->format('Y-m-d H:i:s') ?? '',
                $c->status,
                $c->ai_priority ?? 'Untriaged',
                $c->category?->category_name ?? 'N/A',
                $c->attraction?->attraction_name ?? 'General Site',
                $districtName,
                $c->authority?->authority_name ?? 'Unassigned',
                $c->isSlaBreached() ? 'YES' : 'NO',
                $c->location,
                $c->latitude,
                $c->longitude,
                $c->user?->name ?? 'Anonymous',
                str_replace(["\r", "\n"], ' ', $c->description),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response()->json([
            'status' => 'ok',
            'filename' => 'Johor_Tourism_Complaints_' . date('Y-m-d_His') . '.csv',
            'count' => $complaints->count(),
            'csv' => $csv,
        ]);
    }

    private function buildFilteredQuery(Request $request)
    {
        $query = Complaint::with([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence.uploader',
        ])->withCount('duplicates');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('complaint_no', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && in_array($request->status, Complaint::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority') && in_array($request->priority, Complaint::PRIORITIES, true)) {
            $query->where('ai_priority', $request->priority);
        }

        if ($request->boolean('sla_overdue')) {
            $query->slaOverdue();
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('authority_id')) {
            $query->where('authority_id', $request->integer('authority_id'));
        }

        if ($request->filled('district_id')) {
            $districtId = $request->integer('district_id');
            $query->where(function ($dq) use ($districtId) {
                $dq->whereHas('attraction', fn ($aq) => $aq->where('district_id', $districtId))
                   ->orWhereHas('authority', fn ($auq) => $auq->where('district_id', $districtId));
            });
        }

        return $query;
    }

    /**
     * Show full complaint details for admin triage.
     */
    public function show(Complaint $complaint): JsonResponse
    {
        $complaint->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint.afterEvidence.uploader',
            'duplicates.user',
            'aiSuggestedCategory',
            'aiSuggestedAuthority.district',
            'evidence.uploader',
            'statusHistories.updater',
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => new ComplaintResource($complaint),
        ]);
    }

    /**
     * Assign complaint to a local municipal council.
     */
    public function assignAuthority(Request $request, Complaint $complaint): JsonResponse
    {
        $validated = $request->validate([
            'authority_id' => ['required', 'exists:authorities,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $authority = Authority::findOrFail($validated['authority_id']);
        $updated = $this->workflowService->assignAuthority(
            $complaint,
            $authority,
            $request->user(),
            $validated['remarks'] ?? null
        );

        $updated->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence',
            'statusHistories.updater',
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => "Assigned to {$authority->authority_name}.",
            'data' => new ComplaintResource($updated),
        ]);
    }

    /**
     * Update complaint status with mandatory official remarks and optional after-restoration photos.
     */
    public function updateStatus(Request $request, Complaint $complaint): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Pending,Under Review,In Progress,Resolved'],
            'remarks' => ['required', 'string', 'min:5', 'max:1000'],
            'resolution_caption' => ['nullable', 'string', 'max:255'],
            'after_images' => ['nullable', 'array', 'max:5'],
            'after_images.*' => ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $updated = $this->workflowService->updateStatus(
            $complaint,
            $validated['status'],
            $request->user(),
            $validated['remarks'],
            $request->file('after_images', []),
            $validated['resolution_caption'] ?? null
        );

        $updated->load([
            'user',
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
            'message' => "Status updated to {$validated['status']}.",
            'data' => new ComplaintResource($updated),
        ]);
    }

    /**
     * Refresh or apply AI triage on a complaint.
     */
    public function runAiTriage(Request $request, Complaint $complaint): JsonResponse
    {
        $apply = $request->boolean('apply');
        $updated = $this->workflowService->runAiTriage($complaint, $request->user(), $apply);

        $updated->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence',
            'statusHistories.updater',
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $apply ? 'AI classification & routing applied.' : 'AI triage refreshed.',
            'data' => new ComplaintResource($updated),
        ]);
    }

    /**
     * Batch AI triage untriaged/unassigned complaints.
     */
    public function batchAiTriage(Request $request): JsonResponse
    {
        $count = $this->workflowService->batchAiTriage($request->user());

        return response()->json([
            'status' => 'ok',
            'message' => "AI Batch Triage completed across {$count} complaint(s).",
            'processed_count' => $count,
        ]);
    }
}
