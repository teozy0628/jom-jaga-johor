<?php

namespace Tests\Feature;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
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
}
