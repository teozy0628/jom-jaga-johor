<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AI\ComplaintTriageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ComplaintSubmissionService
{
    public function __construct(
        private readonly ComplaintTriageService $triageService
    ) {}

    /**
     * Create a complaint with AI automated categorization, smart authority routing,
     * evidence storage, initial status audit, and user notification.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $images
     * @return array{complaint: Complaint, triage: array<string, mixed>}
     */
    public function submit(User $user, array $data, array $images = [], string $channel = 'JJJ Web Portal'): array
    {
        $triage = $this->triageService->analyze([
            'description' => $data['description'],
            'location' => $data['location'],
            'attraction_id' => $data['attraction_id'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
        ]);

        $autoCategorized = empty($data['category_id']);
        $resolvedCategoryId = $autoCategorized
            ? $triage['category_id']
            : (int) $data['category_id'];

        $autoAssignEnabled = (bool) config('services.ai.auto_assign_authority', true);
        $resolvedAuthorityId = $autoAssignEnabled ? $triage['authority_id'] : null;

        $complaint = DB::transaction(function () use (
            $user,
            $data,
            $images,
            $channel,
            $triage,
            $autoCategorized,
            $resolvedCategoryId,
            $resolvedAuthorityId
        ) {
            $complaint = Complaint::create([
                'complaint_no' => Complaint::generateComplaintNo(),
                'user_id' => $user->id,
                'category_id' => $resolvedCategoryId,
                'attraction_id' => $data['attraction_id'] ?? null,
                'authority_id' => $resolvedAuthorityId,
                'ai_suggested_category_id' => $triage['category_id'],
                'ai_suggested_authority_id' => $triage['authority_id'],
                'ai_priority' => $triage['priority'],
                'ai_confidence' => $triage['confidence'],
                'ai_reasoning' => $triage['reasoning'],
                'ai_provider' => $triage['provider'],
                'ai_triaged_at' => now(),
                'description' => $data['description'],
                'location' => $data['location'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => Complaint::STATUS_PENDING,
            ]);

            foreach ($images as $file) {
                $path = $file->store('evidence', 'public');
                ComplaintEvidence::create([
                    'complaint_id' => $complaint->id,
                    'file_path' => $path,
                    'file_type' => $file->getMimeType(),
                    'uploaded_at' => now(),
                ]);
            }

            $catNote = $autoCategorized
                ? "AI auto-classified as '{$triage['category_name']}'"
                : "Submitted under selected category (AI suggested '{$triage['category_name']}')";

            $routeNote = $resolvedAuthorityId
                ? " and smart-routed to {$triage['authority_name']}"
                : '';

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'status' => Complaint::STATUS_PENDING,
                'updated_by' => $user->id,
                'remarks' => "Complaint lodged via {$channel}. {$catNote}{$routeNote} [{$triage['priority']} Priority, {$triage['confidence']}% confidence].",
                'created_at' => now(),
            ]);

            $notifSuffix = $resolvedAuthorityId
                ? " and smart-routed to {$triage['authority_name']}."
                : " and queued for review by Johor Tourism authorities.";

            Notification::create([
                'user_id' => $user->id,
                'complaint_id' => $complaint->id,
                'message' => "Your complaint {$complaint->complaint_no} has been received{$notifSuffix}",
                'is_read' => false,
                'created_at' => now(),
            ]);

            return $complaint;
        });

        $complaint->load([
            'user',
            'category',
            'attraction.district',
            'authority.district',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence',
            'statusHistories.updater',
        ]);

        return [
            'complaint' => $complaint,
            'triage' => $triage,
        ];
    }
}
