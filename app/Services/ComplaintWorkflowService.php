<?php

namespace App\Services;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AI\ComplaintTriageService;
use Illuminate\Support\Facades\DB;

class ComplaintWorkflowService
{
    public function __construct(
        private readonly ComplaintTriageService $triageService
    ) {}

    /**
     * Assign a complaint to a local authority council, log audit history, and notify complainant.
     */
    public function assignAuthority(Complaint $complaint, Authority $authority, User $admin, ?string $remarks = null): Complaint
    {
        return DB::transaction(function () use ($complaint, $authority, $admin, $remarks) {
            $complaint->authority_id = $authority->id;

            if ($complaint->status === Complaint::STATUS_PENDING) {
                $complaint->status = Complaint::STATUS_UNDER_REVIEW;
            }

            $complaint->save();

            $remarksText = "Assigned to {$authority->authority_name}.";
            if (! empty($remarks)) {
                $remarksText .= " Note: {$remarks}";
            }

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => $complaint->status,
                'updated_by' => $admin->id,
                'remarks' => $remarksText,
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $complaint->user_id,
                'complaint_id' => $complaint->id,
                'message' => "Your complaint {$complaint->complaint_no} has been assigned to {$authority->authority_name} for municipal enforcement.",
                'is_read' => false,
                'created_at' => now(),
            ]);

            return $complaint->fresh();
        });
    }

    /**
     * Transition complaint status with remarks, log audit history, and notify complainant.
     */
    public function updateStatus(Complaint $complaint, string $newStatus, User $admin, string $remarks): Complaint
    {
        return DB::transaction(function () use ($complaint, $newStatus, $admin, $remarks) {
            $complaint->status = $newStatus;
            $complaint->save();

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => $newStatus,
                'updated_by' => $admin->id,
                'remarks' => $remarks,
                'created_at' => now(),
            ]);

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

            return $complaint->fresh();
        });
    }

    /**
     * Run or apply AI triage on a single complaint.
     */
    public function runAiTriage(Complaint $complaint, User $admin, bool $apply = false): Complaint
    {
        $updated = $this->triageService->triageComplaint($complaint, $apply, $apply);

        if ($apply) {
            ComplaintStatusHistory::create([
                'complaint_id' => $updated->id,
                'status' => $updated->status,
                'updated_by' => $admin->id,
                'remarks' => "AI Triage applied by officer: Category set to '{$updated->category?->category_name}' and routed to '{$updated->authority?->authority_name}' [{$updated->ai_priority} Priority].",
                'created_at' => now(),
            ]);
        }

        return $updated;
    }

    /**
     * Batch AI triage & smart-route all untriaged or unassigned complaints.
     */
    public function batchAiTriage(User $admin): int
    {
        $targets = Complaint::where(function ($q) {
            $q->whereNull('ai_triaged_at')
              ->orWhereNull('authority_id');
        })->get();

        $count = 0;
        foreach ($targets as $complaint) {
            $wasUnassigned = empty($complaint->authority_id);
            $triaged = $this->triageService->triageComplaint($complaint, false, $wasUnassigned);
            if ($wasUnassigned && $triaged->authority_id) {
                ComplaintStatusHistory::create([
                    'complaint_id' => $triaged->id,
                    'status' => $triaged->status,
                    'updated_by' => $admin->id,
                    'remarks' => "Batch AI Smart-Routing assigned case to {$triaged->authority?->authority_name} [{$triaged->ai_priority} Priority].",
                    'created_at' => now(),
                ]);
            }
            $count++;
        }

        return $count;
    }
}
