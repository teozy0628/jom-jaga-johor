<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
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

        // Resources list (includes precise attraction latitude/longitude)
        $resPayload = $this->withToken($adminToken)->getJson('/api/v1/admin/resources')
            ->assertStatus(200)
            ->assertJsonStructure(['districts', 'attractions', 'authorities', 'categories']);
        $this->assertNotNull($resPayload->json('attractions.0.latitude'));
        $this->assertNotNull($resPayload->json('attractions.0.longitude'));

        $districtId = $resPayload->json('districts.0.id');
        $attrRes = $this->withToken($adminToken)->postJson('/api/v1/admin/attractions', [
            'district_id' => $districtId,
            'attraction_name' => 'Mobile Coord Test Landmark ' . uniqid(),
            'location' => 'Jalan Test Johor',
            'latitude' => 1.5123456,
            'longitude' => 103.7123456,
        ]);
        $attrRes->assertStatus(201)
            ->assertJsonPath('data.latitude', 1.5123456)
            ->assertJsonPath('data.longitude', 103.7123456);
        $this->withToken($adminToken)->deleteJson('/api/v1/admin/attractions/' . $attrRes->json('data.id'))
            ->assertStatus(200);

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

    public function test_mobile_api_synced_chatbot_translation_duplicates_before_after_and_gis(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'admin')->first();
        $tourist = User::where('role', 'user')->first();
        $category = \App\Models\ComplaintCategory::first();

        $touristToken = $tourist->createToken('Mobile Tourist')->plainTextToken;
        $adminToken = $admin->createToken('Mobile Officer')->plainTextToken;

        // 1. Mobile AI Chatbot Q&A + Conversational Report
        $this->postJson('/api/v1/chatbot/message', [
            'message' => '陈旭年文化街几点关门？',
            'locale' => 'zh',
        ])->assertStatus(200)
          ->assertJsonPath('intent', 'attraction_info')
          ->assertJsonPath('language', 'zh');

        $chatCreate = $this->withToken($touristToken)->post('/api/v1/chatbot/report', [
            'description' => '陈旭年文化街路灯坏了，需要维修。',
            'location' => 'Jalan Tan Hiok Nee',
            'category_id' => $category->id,
            'latitude' => 1.4571,
            'longitude' => 103.7634,
            'images' => [UploadedFile::fake()->image('mobile_lamp.jpg', 400, 400)],
        ]);
        $chatCreate->assertStatus(201)
            ->assertJsonPath('data.source_language', 'zh');

        $complaintId = $chatCreate->json('data.id');
        $this->assertNotEmpty($chatCreate->json('data.translated_description_ms'));

        // 2. Live 48h/100m duplicate check via Mobile API
        $this->withToken($touristToken)->postJson('/api/v1/complaints/check-duplicates', [
            'latitude' => 1.4572,
            'longitude' => 103.7635,
            'category_id' => $category->id,
        ])->assertStatus(200)
          ->assertJsonPath('found', true);

        // 3. Admin Mobile API uploads After restoration photo & resolves complaint
        app('auth')->forgetGuards();
        $afterFile = UploadedFile::fake()->image('mobile_after.jpg', 400, 400);
        $resolveRes = $this->withToken($adminToken)->post("/api/v1/admin/complaints/{$complaintId}/status", [
            'status' => \App\Models\Complaint::STATUS_RESOLVED,
            'remarks' => 'Pasukan MBJB telah membaiki lampu jalan.',
            'resolution_caption' => 'Fixed via Mobile Officer App',
            'after_images' => [$afterFile],
        ]);
        $resolveRes->assertStatus(200)
            ->assertJsonPath('data.status', \App\Models\Complaint::STATUS_RESOLVED);

        $evidences = $resolveRes->json('data.evidence');
        $this->assertCount(2, $evidences);
        $this->assertEquals('after', $evidences[1]['stage']);
        $this->assertEquals('Fixed via Mobile Officer App', $evidences[1]['caption']);

        $histories = $resolveRes->json('data.status_histories');
        $lastHistory = end($histories);
        $this->assertEquals('zh', $lastHistory['target_language']);
        $this->assertNotEmpty($lastHistory['translated_remarks']);

        // 4. Admin Mobile Dashboard returns GIS map_complaints & sla_overdue KPI
        $this->withToken($adminToken)->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'kpis' => ['sla_overdue'],
                'map_complaints',
            ]);

        // 5. Admin Mobile CSV Export returns structured CSV content
        $exportRes = $this->withToken($adminToken)->getJson('/api/v1/admin/complaints/export');
        $exportRes->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['filename', 'count', 'csv']);
        $this->assertStringContainsString('Complaint No', $exportRes->json('csv'));
    }

    public function test_mobile_forgot_and_reset_password_flow(): void
    {
        Mail::fake();
        $user = User::where('role', 'user')->first();

        $forgotRes = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $forgotRes->assertStatus(200)
            ->assertJsonPath('status', 'ok');

        Mail::assertSent(\App\Mail\PasswordResetCodeMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });

        $code = $forgotRes->json('demo_reset_code');
        $this->assertNotEmpty($code);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(200)
            ->assertJsonPath('status', 'ok');

        // Confirm new password works and restore original demo password
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'newpass123',
        ])->assertStatus(200);

        // When SMTP mailer is configured, demo_reset_code must remain omitted
        config(['mail.default' => 'smtp']);
        $smtpForgotRes = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);
        $smtpForgotRes->assertStatus(200)->assertJsonMissingPath('demo_reset_code');
        config(['mail.default' => 'array']);

        // When HTTPS Brevo API is configured, email dispatches over HTTPS without leaking demo_reset_code
        Http::fake([
            'api.brevo.com/*' => Http::response(['messageId' => '<test@brevo>'], 201),
        ]);
        config(['services.brevo.api_key' => 'xkeysib-test-token']);
        $brevoRes = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);
        $brevoRes->assertStatus(200)->assertJsonMissingPath('demo_reset_code');
        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.brevo.com/v3/smtp/email'));
        config(['services.brevo.api_key' => null]);

        $user->password = \Illuminate\Support\Facades\Hash::make('password');
        $user->save();
    }

    public function test_mobile_expo_push_token_registration_and_notification_dispatch(): void
    {
        Http::fake([
            'exp.host/*' => Http::response(['data' => [['status' => 'ok', 'id' => 'receipt-1']]], 200),
        ]);

        $user = User::where('role', 'user')->first();
        $token = $user->createToken('Push Phone')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/push-tokens', [
            'expo_push_token' => 'ExponentPushToken[jjjTestToken12345]',
            'platform' => 'android',
            'device_name' => 'Pixel Test',
        ])->assertStatus(200)
          ->assertJsonPath('data.expo_push_token', 'ExponentPushToken[jjjTestToken12345]');

        // Creating a notification should trigger ExpoPushService via NotificationObserver
        \App\Models\Notification::create([
            'user_id' => $user->id,
            'message' => 'Your complaint has an official update.',
            'is_read' => false,
            'created_at' => now(),
        ]);

        Http::assertSent(function ($request) {
            $body = $request->data();
            return str_contains($request->url(), 'exp.host/--/api/v2/push/send')
                && ($body[0]['to'] ?? null) === 'ExponentPushToken[jjjTestToken12345]';
        });

        // Unregister token on logout
        $this->withToken($token)->deleteJson('/api/v1/push-tokens', [
            'expo_push_token' => 'ExponentPushToken[jjjTestToken12345]',
        ])->assertStatus(200);

        $this->assertDatabaseMissing('push_tokens', [
            'expo_push_token' => 'ExponentPushToken[jjjTestToken12345]',
        ]);
    }
}
