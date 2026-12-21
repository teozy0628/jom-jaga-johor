<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use App\Services\AI\TourismChatbotService;
use App\Services\ComplaintSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotApiController extends Controller
{
    public function __construct(
        private readonly TourismChatbotService $chatbotService,
        private readonly ComplaintSubmissionService $submissionService
    ) {}

    /**
     * Conversational AI concierge endpoint for mobile tourism Q&A & guided complaint intake.
     */
    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
            'locale' => ['nullable', 'string', 'in:en,ms,zh,ja,ko'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $response = $this->chatbotService->reply(
            $validated['message'],
            $validated['locale'] ?? app()->getLocale(),
            [
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'location' => $validated['location'] ?? null,
            ]
        );

        return response()->json([
            'status' => 'ok',
            ...$response,
        ]);
    }

    /**
     * Submit a formal complaint directly from the mobile AI Chatbot.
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
                : 'Pinned via JJJ Mobile AI Assistant (' . round((float) $validated['latitude'], 5) . ', ' . round((float) $validated['longitude'], 5) . ')',
            'category_id' => $validated['category_id'] ?? null,
            'attraction_id' => $validated['attraction_id'] ?? null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ];

        $result = $this->submissionService->submit(
            $request->user(),
            $payload,
            $request->file('images', []),
            'JJJ Mobile AI Chatbot'
        );

        $complaint = $result['complaint'];
        $complaint->load([
            'category',
            'attraction.district',
            'authority.district',
            'parentComplaint.afterEvidence.uploader',
            'duplicates.user',
            'aiSuggestedCategory',
            'aiSuggestedAuthority',
            'evidence.uploader',
            'statusHistories.updater',
        ]);

        $duplicate = $result['duplicate'] ?? null;

        return response()->json([
            'status' => 'ok',
            'message' => "Complaint {$complaint->complaint_no} created via AI Assistant.",
            'duplicate_master' => $duplicate ? [
                'id' => $duplicate['master']->id,
                'complaint_no' => $duplicate['master']->complaint_no,
                'distance_meters' => $duplicate['distance_meters'],
            ] : null,
            'data' => new ComplaintResource($complaint),
        ], 201);
    }
}
