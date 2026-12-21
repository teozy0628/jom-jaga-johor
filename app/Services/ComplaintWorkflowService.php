<?php

namespace App\Services;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AI\ComplaintTriageService;
use App\Services\AI\MultilingualTranslationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ComplaintWorkflowService
{
    public function __construct(
        private readonly ComplaintTriageService $triageService,
        private readonly MultilingualTranslationService $translationService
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
     * Transition complaint status with remarks, optional after-restoration photos,
     * log audit history, and notify complainant.
     *
     * @param  list<UploadedFile>  $afterImages
     */
    public function updateStatus(
        Complaint $complaint,
        string $newStatus,
        User $admin,
        string $remarks,
        array $afterImages = [],
        ?string $resolutionCaption = null
    ): Complaint {
        return DB::transaction(function () use ($complaint, $newStatus, $admin, $remarks, $afterImages, $resolutionCaption) {
            $complaint->status = $newStatus;
            $complaint->save();

            $uploadedCount = 0;
            foreach ($afterImages as $file) {
                $path = $file->store('evidence/after', 'public');
                ComplaintEvidence::create([
                    'complaint_id' => $complaint->id,
                    'file_path' => $path,
                    'file_type' => $file->getMimeType(),
                    'stage' => ComplaintEvidence::STAGE_AFTER,
                    'uploaded_by' => $admin->id,
                    'caption' => $resolutionCaption,
                    'uploaded_at' => now(),
                ]);
                $uploadedCount++;
            }

            $auditRemarks = $remarks;
            if ($uploadedCount > 0) {
                $auditRemarks .= " [Attached {$uploadedCount} restoration verification photo(s)]";
            }

            $targetLanguage = $complaint->source_language ?: 'en';
            $translated = $this->translationService->translateFromMalay($remarks, $targetLanguage);

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => $newStatus,
                'updated_by' => $admin->id,
                'remarks' => $auditRemarks,
                'translated_remarks' => $translated['translated_text'],
                'target_language' => $targetLanguage,
                'created_at' => now(),
            ]);

            $photoText = $uploadedCount > 0 ? ' Before & After restoration photos are now available to view.' : '';

            if ($targetLanguage !== 'en') {
                $message = $this->translationService->formatNativeStatusNotification(
                    $complaint->complaint_no,
                    $newStatus,
                    $targetLanguage,
                    $translated['translated_text']
                );
            } else {
                $message = match ($newStatus) {
                    Complaint::STATUS_RESOLVED => "Great news! Your complaint {$complaint->complaint_no} has been marked as RESOLVED. Thank you for helping keep Johor beautiful!{$photoText}",
                    Complaint::STATUS_IN_PROGRESS => "Work in progress: Your complaint {$complaint->complaint_no} remediation team has been dispatched on-site.{$photoText}",
                    Complaint::STATUS_UNDER_REVIEW => "Your complaint {$complaint->complaint_no} is currently under technical review by enforcement officers.{$photoText}",
                    default => "Your complaint {$complaint->complaint_no} status was updated to {$newStatus}.{$photoText}",
                };
            }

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
