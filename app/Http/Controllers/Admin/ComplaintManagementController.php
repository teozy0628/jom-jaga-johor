<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintStatusHistory;
use App\Models\District;
use App\Services\ComplaintWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintManagementController extends Controller
{
    public function __construct(
        private readonly ComplaintWorkflowService $workflowService
    ) {}

    /**
     * Display listing of all complaints with administrative filters.
     */
    public function index(Request $request): View
    {
        $query = Complaint::with([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence',
            'beforeEvidence',
            'afterEvidence',
        ])->withCount('duplicates');

        // Search query
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('complaint_no', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status') && in_array($request->status, Complaint::STATUSES)) {
            $query->where('status', $request->status);
        }

        // AI Priority filter
        if ($request->filled('priority') && in_array($request->priority, Complaint::PRIORITIES)) {
            $query->where('ai_priority', $request->priority);
        }

        // SLA overdue filter
        if ($request->boolean('sla_overdue')) {
            $query->slaOverdue();
        }

        // Category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        // Authority filter
        if ($request->filled('authority_id')) {
            $query->where('authority_id', $request->integer('authority_id'));
        }

        // District filter
        if ($request->filled('district_id')) {
            $districtId = $request->integer('district_id');
            $query->where(function ($dq) use ($districtId) {
                $dq->whereHas('attraction', function ($aq) use ($districtId) {
                    $aq->where('district_id', $districtId);
                })->orWhereHas('authority', function ($auq) use ($districtId) {
                    $auq->where('district_id', $districtId);
                });
            });
        }

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $complaints = $query->latest('created_at')->paginate(12)->withQueryString();

        $categories = ComplaintCategory::orderBy('category_name')->get();
        $districts = District::orderBy('district_name')->get();
        $authorities = Authority::with('district')->orderBy('authority_name')->get();
        $slaOverdueCount = Complaint::slaOverdue()->count();

        return view('admin.complaints.index', compact(
            'complaints',
            'categories',
            'districts',
            'authorities',
            'slaOverdueCount'
        ));
    }

    /**
     * Show detailed administrative view of a single complaint.
     */
    public function show(Complaint $complaint): View
    {
        $complaint->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint.afterEvidence',
            'duplicates.user',
            'aiSuggestedCategory',
            'aiSuggestedAuthority.district',
            'evidence',
            'beforeEvidence',
            'afterEvidence',
            'statusHistories.updater',
        ]);

        $districts = District::with(['authorities' => function ($q) {
            $q->orderBy('authority_name');
        }])->orderBy('district_name')->get();

        $googleMapsApiKey = config('services.google_maps.api_key', env('GOOGLE_MAPS_API_KEY', ''));

        return view('admin.complaints.show', compact('complaint', 'districts', 'googleMapsApiKey'));
    }

    /**
     * Assign complaint to a local authority council.
     */
    public function assignAuthority(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'authority_id' => ['required', 'exists:authorities,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $authority = Authority::findOrFail($validated['authority_id']);
        $this->workflowService->assignAuthority($complaint, $authority, Auth::user(), $validated['remarks'] ?? null);

        return back()->with('success', "Complaint successfully assigned to {$authority->authority_name}!");
    }

    /**
     * Update complaint status with mandatory official remarks and optional after-restoration photos.
     */
    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Pending,Under Review,In Progress,Resolved'],
            'remarks' => ['required', 'string', 'min:5', 'max:1000'],
            'resolution_caption' => ['nullable', 'string', 'max:255'],
            'after_images' => ['nullable', 'array', 'max:5'],
            'after_images.*' => ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $this->workflowService->updateStatus(
            $complaint,
            $validated['status'],
            Auth::user(),
            $validated['remarks'],
            $request->file('after_images', []),
            $validated['resolution_caption'] ?? null
        );

        return back()->with('success', "Complaint status updated to {$validated['status']} successfully.");
    }

    /**
     * Re-run AI automated categorization & smart routing on a specific complaint.
     */
    public function runAiTriage(Request $request, Complaint $complaint): RedirectResponse
    {
        $apply = $request->boolean('apply');
        $updated = $this->workflowService->runAiTriage($complaint, Auth::user(), $apply);

        if ($apply) {
            return back()->with('success', "AI classification & smart routing applied ({$updated->category?->category_name} → {$updated->authority?->authority_name}).");
        }

        return back()->with('success', "AI Triage refreshed ({$updated->ai_priority} Priority, {$updated->ai_confidence}% confidence).");
    }

    /**
     * Batch triage & smart-route all complaints missing AI triage or authority assignment.
     */
    public function batchAiTriage(): RedirectResponse
    {
        $count = $this->workflowService->batchAiTriage(Auth::user());

        return back()->with('success', "AI Batch Triage completed across {$count} complaint(s).");
    }

    /**
     * Export complaints data to CSV based on active filters.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Complaint::with(['user', 'category', 'attraction.district', 'authority.district', 'evidence']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('authority_id')) {
            $query->where('authority_id', $request->integer('authority_id'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $filename = 'Johor_Tourism_Complaints_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($query) {
            $file = fopen('php://output', 'w');
            
            // Output UTF-8 BOM for Excel compatibility
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Header Row
            fputcsv($file, [
                'Complaint No',
                'Date Lodged',
                'Status',
                'AI Priority',
                'AI Confidence (%)',
                'Category',
                'Landmark / Attraction',
                'District',
                'Assigned Authority',
                'Location Address',
                'Latitude',
                'Longitude',
                'Tourist Name',
                'Tourist Email',
                'Tourist Phone',
                'Description',
                'Evidence Photos Count',
                'Last Updated',
            ]);

            $query->chunk(100, function ($complaints) use ($file) {
                foreach ($complaints as $c) {
                    $districtName = $c->attraction?->district?->district_name ?? ($c->authority?->district?->district_name ?? 'N/A');

                    fputcsv($file, [
                        $c->complaint_no,
                        $c->created_at->format('Y-m-d H:i:s'),
                        $c->status,
                        $c->ai_priority ?? 'Untriaged',
                        $c->ai_confidence ?? 'N/A',
                        $c->category?->category_name ?? 'N/A',
                        $c->attraction?->attraction_name ?? 'General Site',
                        $districtName,
                        $c->authority?->authority_name ?? 'Unassigned',
                        $c->location,
                        $c->latitude,
                        $c->longitude,
                        $c->user?->name ?? 'Anonymous',
                        $c->user?->email ?? 'N/A',
                        $c->user?->phone ?? 'N/A',
                        str_replace(["\r", "\n"], ' ', $c->description),
                        $c->evidence->count(),
                        $c->updated_at->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($file);
        }, 200, $headers);
    }
}
