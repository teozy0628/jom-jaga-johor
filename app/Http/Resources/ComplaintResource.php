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
                'uploaded_at' => $item->uploaded_at?->toIso8601String(),
            ])->values()),
            'status_histories' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($h) => [
                'id' => $h->id,
                'status' => $h->status,
                'remarks' => $h->remarks,
                'updated_by' => $h->updater?->name,
                'updater_role' => $h->updater?->role,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
