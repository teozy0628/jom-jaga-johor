<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AI\ComplaintTriageService;
use App\Services\AI\MultilingualTranslationService;
use App\Services\DuplicateComplaintService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ComplaintSubmissionService
{
    public function __construct(
        private readonly ComplaintTriageService $triageService,
        private readonly DuplicateComplaintService $duplicateService,
        private readonly MultilingualTranslationService $translationService
    ) {}

    /**
     * Create a complaint with AI automated categorization, smart authority routing,
     * duplicate detection (48h / 100m / same category), evidence storage, initial
     * status audit, and user notification.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $images
     * @return array{complaint: Complaint, triage: array<string, mixed>, duplicate: array{master: Complaint, distance_meters: float}|null}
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

        $translation = $this->translationService->translateToMalay($data['description']);

        $autoCategorized = empty($data['category_id']);
        $resolvedCategoryId = $autoCategorized
            ? $triage['category_id']
            : (int) $data['category_id'];

        $autoAssignEnabled = (bool) config('services.ai.auto_assign_authority', true);
        $resolvedAuthorityId = $autoAssignEnabled ? $triage['authority_id'] : null;

        $duplicateMatch = $this->duplicateService->findNearbyDuplicate(
            (float) $data['latitude'],
            (float) $data['longitude'],
            $resolvedCategoryId
        );

        if ($duplicateMatch && $duplicateMatch['master']->authority_id) {
            $resolvedAuthorityId = $duplicateMatch['master']->authority_id;
        }

        $complaint = null;
        $maxAttempts = 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $complaint = DB::transaction(function () use (
                    $user,
                    $data,
                    $images,
                    $channel,
                    $triage,
                    $autoCategorized,
                    $resolvedCategoryId,
                    $resolvedAuthorityId,
                    $duplicateMatch,
                    $translation
                ) {
                    $complaint = Complaint::create([
                        'complaint_no' => Complaint::generateComplaintNo(),
                        'user_id' => $user->id,
                        'category_id' => $resolvedCategoryId,
                        'attraction_id' => $data['attraction_id'] ?? null,
                        'authority_id' => $resolvedAuthorityId,
                        'parent_complaint_id' => $duplicateMatch['master']->id ?? null,
                        'ai_suggested_category_id' => $triage['category_id'],
                        'ai_suggested_authority_id' => $triage['authority_id'],
                        'ai_priority' => $triage['priority'],
                        'ai_confidence' => $triage['confidence'],
                        'ai_reasoning' => $triage['reasoning'],
                        'ai_provider' => $triage['provider'],
                        'ai_triaged_at' => now(),
                        'description' => $data['description'],
                        'source_language' => $translation['source_language'],
                        'translated_description_ms' => $translation['translated_text'],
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
                            'stage' => ComplaintEvidence::STAGE_BEFORE,
                            'uploaded_by' => $user->id,
                            'uploaded_at' => now(),
                        ]);
                    }

                    $catNote = $autoCategorized
                        ? "AI auto-classified as '{$triage['category_name']}'"
                        : "Submitted under selected category (AI suggested '{$triage['category_name']}')";

                    $routeNote = $resolvedAuthorityId
                        ? " and smart-routed to " . ($duplicateMatch['master']->authority?->authority_name ?? $triage['authority_name'])
                        : '';

                    $duplicateNote = $duplicateMatch
                        ? " Linked to master ticket {$duplicateMatch['master']->complaint_no} ({$duplicateMatch['distance_meters']}m away within 48h) to prevent duplicate council dispatch."
                        : '';

                    ComplaintStatusHistory::create([
                        'complaint_id' => $complaint->id,
                        'status' => Complaint::STATUS_PENDING,
                        'updated_by' => $user->id,
                        'remarks' => "Complaint lodged via {$channel}. {$catNote}{$routeNote} [{$triage['priority']} Priority, {$triage['confidence']}% confidence].{$duplicateNote}",
                        'created_at' => now(),
                    ]);

                    if ($duplicateMatch) {
                        ComplaintStatusHistory::create([
                            'complaint_id' => $duplicateMatch['master']->id,
                            'status' => $duplicateMatch['master']->status,
                            'updated_by' => $user->id,
                            'remarks' => "Clustered citizen report {$complaint->complaint_no} ({$duplicateMatch['distance_meters']}m away) linked to this master ticket.",
                            'created_at' => now(),
                        ]);
                    }

                    $notifSuffix = $resolvedAuthorityId
                        ? " and smart-routed to " . ($duplicateMatch['master']->authority?->authority_name ?? $triage['authority_name']) . "."
                        : " and queued for review by Johor Tourism authorities.";

                    if ($duplicateMatch) {
                        $notifSuffix .= " Linked with nearby active report {$duplicateMatch['master']->complaint_no}.";
                    }

                    Notification::create([
                        'user_id' => $user->id,
                        'complaint_id' => $complaint->id,
                        'message' => "Your complaint {$complaint->complaint_no} has been received{$notifSuffix}",
                        'is_read' => false,
                        'created_at' => now(),
                    ]);

                    return $complaint;
                }, attempts: 3);

                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        $complaint->load([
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
            'statusHistories.updater',
        ]);

        return [
            'complaint' => $complaint,
            'triage' => $triage,
            'duplicate' => $duplicateMatch,
        ];
    }
}
