<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\TouristAttraction;
use App\Services\AI\ComplaintTriageService;
use App\Services\ComplaintSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(
        private readonly ComplaintTriageService $triageService,
        private readonly ComplaintSubmissionService $submissionService
    ) {}
    /**
     * Display listing of complaints submitted by the authenticated user.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Complaint::with(['category', 'attraction', 'authority', 'evidence'])
            ->where('user_id', $user->id);

        if ($request->filled('status') && in_array($request->status, Complaint::STATUSES)) {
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

        $complaints = $query->latest()->paginate(8)->withQueryString();

        // User specific summary metrics
        $userStats = [
            'total' => Complaint::where('user_id', $user->id)->count(),
            'pending' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_PENDING)->count(),
            'under_review' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_UNDER_REVIEW)->count(),
            'in_progress' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'resolved' => Complaint::where('user_id', $user->id)->where('status', Complaint::STATUS_RESOLVED)->count(),
        ];

        return view('complaints.index', compact('complaints', 'userStats'));
    }

    /**
     * Show complaint submission form.
     */
    public function create(Request $request): View
    {
        $categories = ComplaintCategory::orderBy('category_name')->get();
        $districts = District::with(['touristAttractions' => function ($q) {
            $q->orderBy('attraction_name');
        }])->orderBy('district_name')->get();

        $selectedAttraction = null;
        if ($request->filled('attraction_id')) {
            $selectedAttraction = TouristAttraction::with('district')->find($request->integer('attraction_id'));
        }

        $googleMapsApiKey = config('services.google_maps.api_key', env('GOOGLE_MAPS_API_KEY', ''));

        return view('complaints.create', compact('categories', 'districts', 'selectedAttraction', 'googleMapsApiKey'));
    }

    /**
     * Real-time AI preview endpoint for automated categorization & smart council routing.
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

        $result = $this->triageService->analyze($validated);

        return response()->json([
            'status' => 'ok',
            'data' => $result,
        ]);
    }

    /**
     * Handle submission of a new complaint.
     */
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $result = $this->submissionService->submit(
            $request->user(),
            $request->validated(),
            $request->file('images', []),
            'JJJ Web Portal'
        );

        $complaint = $result['complaint'];
        $triage = $result['triage'];

        return redirect()->route('complaints.show', $complaint)
            ->with('success', "Complaint {$complaint->complaint_no} submitted & smart-routed to {$triage['authority_name']} ({$triage['priority']} Priority)!");
    }

    /**
     * Display detailed timeline and evidence for a complaint.
     */
    public function show(Complaint $complaint): View
    {
        $user = Auth::user();

        // Ensure user can only view their own complaint unless admin
        if (! $user->isAdmin() && $complaint->user_id !== $user->id) {
            abort(403, 'Unauthorized access: You may only view your own complaints.');
        }

        $complaint->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'evidence',
            'statusHistories.updater',
        ]);

        $googleMapsApiKey = config('services.google_maps.api_key', env('GOOGLE_MAPS_API_KEY', ''));

        return view('complaints.show', compact('complaint', 'googleMapsApiKey'));
    }

    /**
     * Public reference tracking lookup view (search by complaint_no).
     */
    public function track(Request $request): View
    {
        $complaintNo = $request->query('reference') ? trim($request->query('reference')) : null;
        $complaint = null;

        if ($complaintNo) {
            $complaint = Complaint::with([
                'category',
                'attraction.district',
                'authority',
                'evidence',
                'statusHistories.updater',
            ])->where('complaint_no', $complaintNo)->first();
        }

        $googleMapsApiKey = config('services.google_maps.api_key', env('GOOGLE_MAPS_API_KEY', ''));

        return view('complaints.track', compact('complaint', 'complaintNo', 'googleMapsApiKey'));
    }
}
