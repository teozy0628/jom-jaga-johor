<?php

namespace App\Http\Controllers;

use App\Services\AI\TourismChatbotService;
use App\Services\ComplaintSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly TourismChatbotService $chatbotService,
        private readonly ComplaintSubmissionService $submissionService
    ) {}

    /**
     * Handle conversational AI concierge queries and guided repair intake prompts.
     */
    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $response = $this->chatbotService->reply(
            $validated['message'],
            app()->getLocale(),
            [
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'location' => $validated['location'] ?? null,
            ]
        );

        return response()->json([
            'status' => 'ok',
            'authenticated' => auth()->check(),
            ...$response,
        ]);
    }

    /**
     * Submit a formal complaint directly from the conversational AI assistant widget.
     */
    public function submitComplaint(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'min:5', 'max:3000'],
            'location' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:complaint_categories,id'],
            'attraction_id' => ['nullable', 'exists:tourist_attractions,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $payload = [
            'description' => $validated['description'],
            'location' => ! empty($validated['location'])
                ? $validated['location']
                : 'Pinned via JJJ AI Assistant (' . round((float) $validated['latitude'], 5) . ', ' . round((float) $validated['longitude'], 5) . ')',
            'category_id' => $validated['category_id'] ?? null,
            'attraction_id' => $validated['attraction_id'] ?? null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ];

        $result = $this->submissionService->submit(
            $request->user(),
            $payload,
            $request->file('images', []),
            'JJJ AI Tourism Chatbot'
        );

        $complaint = $result['complaint'];
        $triage = $result['triage'];
        $duplicate = $result['duplicate'] ?? null;

        return response()->json([
            'status' => 'ok',
            'complaint_no' => $complaint->complaint_no,
            'category_name' => $complaint->category?->category_name ?? $triage['category_name'],
            'authority_name' => $complaint->authority?->authority_name ?? $triage['authority_name'],
            'priority' => $complaint->ai_priority ?? $triage['priority'],
            'source_language' => $complaint->source_language,
            'translated_description_ms' => $complaint->translated_description_ms,
            'duplicate_master' => $duplicate ? [
                'complaint_no' => $duplicate['master']->complaint_no,
                'distance_meters' => $duplicate['distance_meters'],
            ] : null,
            'show_url' => route('complaints.show', $complaint),
            'track_url' => route('complaints.track', ['reference' => $complaint->complaint_no]),
        ], 201);
    }
}
