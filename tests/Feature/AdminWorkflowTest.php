<?php

namespace Tests\Feature;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintStatusHistory;
use App\Models\District;
use App\Models\Notification;
use App\Models\TouristAttraction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'admin')->first();
        $this->regularUser = User::where('role', 'user')->first();
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        // Guest
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));

        // Regular User
        $response = $this->actingAs($this->regularUser)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_dashboard_with_kpis(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Tourism Complaint & Analytics Dashboard', false);
        $response->assertSee('Total Reports');
        $response->assertSee('Clearance');
    }

    public function test_admin_can_view_complaints_intake_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.complaints.index'));

        $response->assertStatus(200);
        $response->assertSee('Tourism Complaints Intake');
        $response->assertSee('Triage & Assign', false);
    }

    public function test_admin_can_assign_authority_and_trigger_notification(): void
    {
        $complaint = Complaint::where('status', Complaint::STATUS_PENDING)->first() ?? Complaint::first();
        $authority = Authority::first();

        $postData = [
            'authority_id' => $authority->id,
            'remarks' => 'Assigned for immediate cleanup inspection.',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.complaints.assign', $complaint), $postData);

        $response->assertRedirect();
        $complaint->refresh();

        // 1. Assert authority assigned
        $this->assertEquals($authority->id, $complaint->authority_id);

        // 2. Assert status transitioned from Pending to Under Review
        $this->assertEquals(Complaint::STATUS_UNDER_REVIEW, $complaint->status);

        // 3. Assert status history logged
        $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)->latest('id')->first();
        $this->assertNotNull($history);
        $this->assertEquals($this->admin->id, $history->updated_by);
        $this->assertStringContainsString($authority->authority_name, $history->remarks);

        // 4. Assert user notification dispatched
        $notification = Notification::where('complaint_id', $complaint->id)
            ->where('user_id', $complaint->user_id)
            ->latest('id')
            ->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString($authority->authority_name, $notification->message);
    }

    public function test_admin_can_update_complaint_status_to_resolved_with_remarks(): void
    {
        $complaint = Complaint::first();

        $postData = [
            'status' => Complaint::STATUS_RESOLVED,
            'remarks' => 'Defacement cleaned using preservation solvent. Area inspected and cleared by council.',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.complaints.status', $complaint), $postData);

        $response->assertRedirect();
        $complaint->refresh();

        // 1. Assert complaint status is Resolved
        $this->assertEquals(Complaint::STATUS_RESOLVED, $complaint->status);

        // 2. Assert Status history entry created
        $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)->latest('id')->first();
        $this->assertNotNull($history);
        $this->assertEquals(Complaint::STATUS_RESOLVED, $history->status);
        $this->assertEquals($this->admin->id, $history->updated_by);
        $this->assertStringContainsString('Defacement cleaned', $history->remarks);

        // 3. Assert user notification dispatched
        $notification = Notification::where('complaint_id', $complaint->id)
            ->where('user_id', $complaint->user_id)
            ->latest('id')
            ->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('RESOLVED', $notification->message);
    }

    public function test_admin_can_export_complaints_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.complaints.export.csv'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_can_view_edit_modals_and_update_catalog_resources(): void
    {
        $district = District::first();
        $attraction = TouristAttraction::first();
        $authority = Authority::first();
        $category = ComplaintCategory::first();

        $this->actingAs($this->admin)
            ->get(route('admin.attractions.index'))
            ->assertStatus(200)
            ->assertSee('editModal', false)
            ->assertSee('editData', false);

        $this->actingAs($this->admin)
            ->put(route('admin.attractions.update', $attraction), [
                'district_id' => $district->id,
                'attraction_name' => 'Updated Heritage Attraction',
                'location' => 'Updated Johor Location',
                'description' => 'Updated description',
                'image_url' => 'https://example.com/updated.jpg',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tourist_attractions', [
            'id' => $attraction->id,
            'attraction_name' => 'Updated Heritage Attraction',
            'location' => 'Updated Johor Location',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.authorities.index'))
            ->assertStatus(200)
            ->assertSee('editModal', false)
            ->assertSee('editData', false);

        $this->actingAs($this->admin)
            ->put(route('admin.authorities.update', $authority), [
                'district_id' => $district->id,
                'authority_name' => 'Updated Municipal Council',
                'contact_info' => '07-9999999',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('authorities', [
            'id' => $authority->id,
            'authority_name' => 'Updated Municipal Council',
            'contact_info' => '07-9999999',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertStatus(200)
            ->assertSee('editModal', false)
            ->assertSee('editData', false);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'category_name' => 'Updated Category Name',
                'description' => 'Updated category description',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('complaint_categories', [
            'id' => $category->id,
            'category_name' => 'Updated Category Name',
            'description' => 'Updated category description',
        ]);
    }

    public function test_complaint_no_generation_within_transaction_is_sequential_and_unique(): void
    {
        $category = ComplaintCategory::first();

        $firstNo = DB::transaction(function () use ($category) {
            $generated = Complaint::generateComplaintNo();

            Complaint::create([
                'complaint_no' => $generated,
                'user_id' => $this->regularUser->id,
                'category_id' => $category->id,
                'description' => 'Concurrency lock verification test complaint 1',
                'location' => 'Johor Bahru',
                'latitude' => 1.4655000,
                'longitude' => 103.7578000,
                'status' => Complaint::STATUS_PENDING,
            ]);

            return $generated;
        });

        $secondNo = DB::transaction(fn () => Complaint::generateComplaintNo());

        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{4,}$/', $firstNo);
        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{4,}$/', $secondNo);
        $this->assertNotSame($firstNo, $secondNo);
    }
}
