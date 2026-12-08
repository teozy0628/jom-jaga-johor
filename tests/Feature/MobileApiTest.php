<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    public function test_mobile_api_health_and_meta_bootstrap(): void
    {
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');

        $meta = $this->getJson('/api/v1/meta');
        $meta->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'status',
                'stats' => ['total_complaints', 'resolved_complaints', 'in_progress', 'attractions_count', 'districts_count'],
                'districts',
                'categories',
                'authorities',
            ]);

        $this->getJson('/api/v1/attractions')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_mobile_user_auth_lifecycle_and_complaint_submission_with_ai(): void
    {
        Storage::fake('public');

        $uniqueEmail = 'mobile.tester.' . uniqid() . '@example.com';

        // 1. Register via API
        $regRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile Tourist',
            'email' => $uniqueEmail,
            'phone' => '+60129998888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'device_name' => 'Pixel 9 Test',
        ]);

        $regRes->assertStatus(201)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $token = $regRes->json('token');

        // 2. Fetch /auth/me
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', $uniqueEmail);

        // 3. Preview AI Classification & Smart Routing
        $aiRes = $this->withToken($token)->postJson('/api/v1/complaints/ai-analyze', [
            'description' => 'Severe graffiti vandalism sprayed across the historic wall at Tan Hiok Nee.',
            'location' => 'Jalan Tan Hiok Nee, Johor Bahru',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
        ]);

        $aiRes->assertStatus(200)
            ->assertJsonPath('status', 'ok');
        $this->assertStringContainsString('Vandalism', $aiRes->json('data.category_name'));

        // 4. Submit complaint via multipart form with AI auto-classification
        $photo = UploadedFile::fake()->image('mobile_evidence.jpg', 800, 600)->size(600);

        $storeRes = $this->withToken($token)->post('/api/v1/complaints', [
            'auto_classify' => 1,
            'location' => 'Jalan Tan Hiok Nee, Johor Bahru',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
            'description' => 'Severe graffiti vandalism sprayed across the historic wall at Tan Hiok Nee.',
            'images' => [$photo],
        ], ['Accept' => 'application/json']);

        $storeRes->assertStatus(201)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'complaint_no',
                    'status',
                    'category',
                    'authority',
                    'ai_triage' => ['priority', 'confidence', 'reasoning', 'provider'],
                    'evidence',
                    'status_histories',
                ],
            ]);

        $complaintNo = $storeRes->json('data.complaint_no');
        $complaintId = $storeRes->json('data.id');

        // 5. Public tracking endpoint
        $this->getJson("/api/v1/track/{$complaintNo}")
            ->assertStatus(200)
            ->assertJsonPath('data.complaint_no', $complaintNo);

        // 6. List user's complaints and detail
        $this->withToken($token)->getJson('/api/v1/complaints')
            ->assertStatus(200)
            ->assertJsonPath('stats.total', 1);

        $this->withToken($token)->getJson("/api/v1/complaints/{$complaintId}")
            ->assertStatus(200)
            ->assertJsonPath('data.complaint_no', $complaintNo);

        // 7. Notifications endpoint & mark all read
        $this->withToken($token)->getJson('/api/v1/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1);

        $this->withToken($token)->postJson('/api/v1/notifications/read-all')
            ->assertStatus(200);

        $this->withToken($token)->getJson('/api/v1/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);

        // 8. Logout
        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        // Cleanup test user (cascades complaint, evidence, history, notifications)
        User::where('email', $uniqueEmail)->delete();
    }

    public function test_mobile_non_admin_cannot_access_admin_api(): void
    {
        $regularUser = User::where('role', 'user')->first();
        $userToken = $regularUser->createToken('test-user')->plainTextToken;

        $this->withToken($userToken)->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_mobile_admin_api_dashboard_triage_and_resource_management(): void
    {
        $admin = User::where('role', 'admin')->first();

        // Admin login via API
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
            'device_name' => 'Officer Phone',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('user.role', 'admin');

        $adminToken = $loginRes->json('token');

        // Dashboard analytics
        $this->withToken($adminToken)->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'kpis' => ['total', 'pending', 'under_review', 'in_progress', 'resolved', 'urgent', 'resolution_rate'],
                'category_breakdown',
                'district_breakdown',
                'monthly_trends',
                'recent_complaints',
            ]);

        // List complaints & batch triage
        $listRes = $this->withToken($adminToken)->getJson('/api/v1/admin/complaints');
        $listRes->assertStatus(200)->assertJsonPath('status', 'ok');

        $complaintId = $listRes->json('data.0.id');

        $this->withToken($adminToken)->postJson('/api/v1/admin/complaints/batch-triage')
            ->assertStatus(200);

        // AI triage on single complaint
        $this->withToken($adminToken)->postJson("/api/v1/admin/complaints/{$complaintId}/ai-triage", ['apply' => true])
            ->assertStatus(200);

        // Resources list
        $this->withToken($adminToken)->getJson('/api/v1/admin/resources')
            ->assertStatus(200)
            ->assertJsonStructure(['districts', 'attractions', 'authorities', 'categories']);

        // Create & delete a test category via Admin Mobile API
        $catRes = $this->withToken($adminToken)->postJson('/api/v1/admin/categories', [
            'category_name' => 'Mobile Test Category ' . uniqid(),
            'description' => 'Created from mobile admin test.',
        ]);
        $catRes->assertStatus(201);
        $catId = $catRes->json('data.id');

        $this->withToken($adminToken)->deleteJson("/api/v1/admin/categories/{$catId}")
            ->assertStatus(200);
    }
}
