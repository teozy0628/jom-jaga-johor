<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\District;
use App\Models\Notification;
use App\Models\TouristAttraction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ComplaintController extends Controller
{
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
     * Handle submission of a new complaint.
     */
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        $complaint = DB::transaction(function () use ($validated, $user, $request) {
            // 1. Generate unique reference code
            $complaintNo = Complaint::generateComplaintNo();

            // 2. Pre-assign authority if attraction is selected
            $authorityId = null;
            if (! empty($validated['attraction_id'])) {
                $attraction = TouristAttraction::find($validated['attraction_id']);
                if ($attraction) {
                    $authorityId = Authority::where('district_id', $attraction->district_id)->value('id');
                }
            }

            // 3. Create complaint record
            $complaint = Complaint::create([
                'complaint_no' => $complaintNo,
                'user_id' => $user->id,
                'category_id' => $validated['category_id'],
                'attraction_id' => $validated['attraction_id'] ?? null,
                'authority_id' => $authorityId,
                'description' => $validated['description'],
                'location' => $validated['location'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'status' => Complaint::STATUS_PENDING,
            ]);

            // 4. Store uploaded photos in public evidence disk
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('evidence', 'public');
                    ComplaintEvidence::create([
                        'complaint_id' => $complaint->id,
                        'file_path' => $path,
                        'file_type' => $file->getMimeType(),
                        'uploaded_at' => now(),
                    ]);
                }
            }

            // 5. Append initial status history
            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => Complaint::STATUS_PENDING,
                'updated_by' => $user->id,
                'remarks' => 'Complaint lodged by citizen/tourist via JJJ Web Portal.',
                'created_at' => now(),
            ]);

            // 6. Create in-app notification confirming receipt
            Notification::create([
                'user_id' => $user->id,
                'complaint_id' => $complaint->id,
                'message' => "Your complaint {$complaint->complaint_no} has been received and queued for review by Johor Tourism authorities.",
                'is_read' => false,
                'created_at' => now(),
            ]);

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint)
            ->with('success', "Complaint {$complaint->complaint_no} submitted successfully! You can track its live status below.");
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
