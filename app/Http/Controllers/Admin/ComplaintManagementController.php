<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintStatusHistory;
use App\Models\District;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintManagementController extends Controller
{
    /**
     * Display listing of all complaints with administrative filters.
     */
    public function index(Request $request): View
    {
        $query = Complaint::with(['user', 'category', 'attraction.district', 'authority.district', 'evidence']);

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

        return view('admin.complaints.index', compact(
            'complaints',
            'categories',
            'districts',
            'authorities'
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
            'evidence',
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
        $admin = Auth::user();

        DB::transaction(function () use ($complaint, $authority, $admin, $validated) {
            $complaint->authority_id = $authority->id;

            // Automatically move from Pending to Under Review if unreviewed
            if ($complaint->status === Complaint::STATUS_PENDING) {
                $complaint->status = Complaint::STATUS_UNDER_REVIEW;
            }

            $complaint->save();

            // Append status history
            $remarksText = "Assigned to {$authority->authority_name}.";
            if (! empty($validated['remarks'])) {
                $remarksText .= " Note: " . $validated['remarks'];
            }

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => $complaint->status,
                'updated_by' => $admin->id,
                'remarks' => $remarksText,
                'created_at' => now(),
            ]);

            // Dispatch notification to citizen
            Notification::create([
                'user_id' => $complaint->user_id,
                'complaint_id' => $complaint->id,
                'message' => "Your complaint {$complaint->complaint_no} has been assigned to {$authority->authority_name} for municipal enforcement.",
                'is_read' => false,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Complaint successfully assigned to {$authority->authority_name}!");
    }

    /**
     * Update complaint status with mandatory official remarks.
     */
    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Pending,Under Review,In Progress,Resolved'],
            'remarks' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $admin = Auth::user();

        DB::transaction(function () use ($complaint, $admin, $validated) {
            $oldStatus = $complaint->status;
            $newStatus = $validated['status'];

            $complaint->status = $newStatus;
            $complaint->save();

            // Record status history audit
            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => $newStatus,
                'updated_by' => $admin->id,
                'remarks' => $validated['remarks'],
                'created_at' => now(),
            ]);

            // Dispatch notification to user
            $message = match ($newStatus) {
                Complaint::STATUS_RESOLVED => "Great news! Your complaint {$complaint->complaint_no} has been marked as RESOLVED. Thank you for helping keep Johor beautiful!",
                Complaint::STATUS_IN_PROGRESS => "Work in progress: Your complaint {$complaint->complaint_no} remediation team has been dispatched on-site.",
                Complaint::STATUS_UNDER_REVIEW => "Your complaint {$complaint->complaint_no} is currently under technical review by enforcement officers.",
                default => "Your complaint {$complaint->complaint_no} status was updated to {$newStatus}.",
            };

            Notification::create([
                'user_id' => $complaint->user_id,
                'complaint_id' => $complaint->id,
                'message' => $message,
                'is_read' => false,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Complaint status updated to {$validated['status']} successfully.");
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
