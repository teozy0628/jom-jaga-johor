<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\TouristAttraction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintSubmissionTest extends TestCase
{
    public function test_homepage_is_accessible(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('JOM JAGA');
    }

    public function test_attractions_directory_loads(): void
    {
        $response = $this->get(route('attractions.index'));
        $response->assertStatus(200);
        $response->assertSee('Johor Tourist Attractions Directory');
    }

    public function test_guest_is_redirected_to_login_when_submitting_complaint(): void
    {
        $response = $this->get(route('complaints.create'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_submit_complaint_with_evidence(): void
    {
        Storage::fake('public');

        $user = User::where('role', 'user')->first() ?? User::factory()->create(['role' => 'user']);
        $category = ComplaintCategory::first();
        $attraction = TouristAttraction::first();

        $image = UploadedFile::fake()->image('vandalism_wall.jpg', 800, 600)->size(1500); // 1.5MB

        $postData = [
            'category_id' => $category->id,
            'attraction_id' => $attraction->id,
            'location' => 'Main Heritage Gate, Johor Bahru',
            'latitude' => 1.4589200,
            'longitude' => 103.7618500,
            'description' => 'Graffiti spray tags spotted on the commemorative plaque and front gate.',
            'images' => [$image],
        ];

        $response = $this->actingAs($user)->post(route('complaints.store'), $postData);

        // 1. Assert redirection to show page
        $complaint = Complaint::where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($complaint);
        $response->assertRedirect(route('complaints.show', $complaint));

        // 2. Assert Complaint No format
        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{4}$/', $complaint->complaint_no);
        $this->assertEquals(Complaint::STATUS_PENDING, $complaint->status);

        // 3. Assert Evidence stored
        $this->assertCount(1, $complaint->evidence);
        $evidence = $complaint->evidence->first();
        Storage::disk('public')->assertExists($evidence->file_path);

        // 4. Assert Initial Status History created
        $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)->first();
        $this->assertNotNull($history);
        $this->assertEquals(Complaint::STATUS_PENDING, $history->status);
        $this->assertEquals($user->id, $history->updated_by);

        // 5. Assert In-App Notification created
        $notification = Notification::where('complaint_id', $complaint->id)
            ->where('user_id', $user->id)
            ->first();
        $this->assertNotNull($notification);
        $this->assertFalse($notification->is_read);
        $this->assertStringContainsString($complaint->complaint_no, $notification->message);
    }

    public function test_public_can_track_complaint_by_reference_no(): void
    {
        $complaint = Complaint::first();

        $response = $this->get(route('complaints.track', ['reference' => $complaint->complaint_no]));
        $response->assertStatus(200);
        $response->assertSee($complaint->complaint_no);
        $response->assertSee('Stage Progression');
    }
}
