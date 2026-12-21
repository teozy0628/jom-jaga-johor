<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintResource extends JsonResource
{
    /**
     * Transform the complaint into a mobile-friendly JSON structure.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'complaint_no' => $this->complaint_no,
            'status' => $this->status,
            'status_label' => $this->status_badge['label'] ?? $this->status,
            'description' => $this->description,
            'source_language' => $this->source_language ?? 'en',
            'source_language_label' => $this->source_language_label,
            'translated_description_ms' => $this->translated_description_ms,
            'location' => $this->location,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ] : null),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->category_name,
            ]),
            'attraction' => $this->whenLoaded('attraction', fn () => $this->attraction ? [
                'id' => $this->attraction->id,
                'name' => $this->attraction->attraction_name,
                'location' => $this->attraction->location,
                'district' => $this->attraction->district?->district_name,
            ] : null),
            'authority' => $this->whenLoaded('authority', fn () => $this->authority ? [
                'id' => $this->authority->id,
                'name' => $this->authority->authority_name,
                'contact_info' => $this->authority->contact_info,
                'district' => $this->authority->district?->district_name,
            ] : null),
            'ai_triage' => [
                'priority' => $this->ai_priority,
                'confidence' => $this->ai_confidence,
                'reasoning' => $this->ai_reasoning,
                'provider' => $this->ai_provider,
                'triaged_at' => $this->ai_triaged_at?->toIso8601String(),
                'suggested_category' => $this->whenLoaded('aiSuggestedCategory', fn () => $this->aiSuggestedCategory?->category_name),
                'suggested_authority' => $this->whenLoaded('aiSuggestedAuthority', fn () => $this->aiSuggestedAuthority?->authority_name),
            ],
            'evidence' => $this->whenLoaded('evidence', fn () => $this->evidence->map(fn ($item) => [
                'id' => $item->id,
                'url' => url($item->url),
                'file_type' => $item->file_type,
                'stage' => $item->stage ?? 'before',
                'caption' => $item->caption,
                'uploaded_by' => $item->relationLoaded('uploader') ? $item->uploader?->name : null,
                'uploaded_at' => $item->uploaded_at?->toIso8601String(),
            ])->values()),
            'parent_complaint' => $this->whenLoaded('parentComplaint', fn () => $this->parentComplaint ? [
                'id' => $this->parentComplaint->id,
                'complaint_no' => $this->parentComplaint->complaint_no,
                'status' => $this->parentComplaint->status,
                'after_evidence' => $this->parentComplaint->relationLoaded('afterEvidence')
                    ? $this->parentComplaint->afterEvidence->map(fn ($item) => [
                        'id' => $item->id,
                        'url' => url($item->url),
                        'file_type' => $item->file_type,
                        'stage' => 'after',
                        'caption' => $item->caption,
                        'uploaded_by' => $item->relationLoaded('uploader') ? $item->uploader?->name : null,
                        'uploaded_at' => $item->uploaded_at?->toIso8601String(),
                    ])->values()
                    : [],
            ] : null),
            'duplicates_count' => $this->duplicates_count ?? ($this->relationLoaded('duplicates') ? $this->duplicates->count() : 0),
            'duplicates' => $this->whenLoaded('duplicates', fn () => $this->duplicates->map(fn ($d) => [
                'id' => $d->id,
                'complaint_no' => $d->complaint_no,
                'status' => $d->status,
                'user_name' => $d->relationLoaded('user') ? $d->user?->name : null,
                'created_at' => $d->created_at?->toIso8601String(),
            ])->values()),
            'sla' => [
                'target_hours' => $this->sla_target_hours,
                'deadline_at' => $this->sla_deadline?->toIso8601String(),
                'is_overdue' => $this->isSlaBreached(),
                'overdue_hours' => $this->sla_overdue_hours,
                'remaining_hours' => $this->sla_remaining_hours,
            ],
            'status_histories' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($h) => [
                'id' => $h->id,
                'status' => $h->status,
                'remarks' => $h->remarks,
                'translated_remarks' => $h->translated_remarks,
                'target_language' => $h->target_language,
                'updated_by' => $h->updater?->name,
                'updater_role' => $h->updater?->role,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
