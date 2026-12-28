<?php

namespace Tests\Feature;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiTriageTest extends TestCase
{
    protected User $user;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::where('role', 'user')->first();
        $this->admin = User::where('role', 'admin')->first();
    }

    public function test_user_can_preview_ai_classification_and_smart_routing(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'Someone sprayed red graffiti on the historic wall and scratched the heritage plaque.',
            'location' => 'Jalan Tan Hiok Nee, Johor Bahru',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'status',
                'data' => [
                    'category_id',
                    'category_name',
                    'authority_id',
                    'authority_name',
                    'district_name',
                    'priority',
                    'confidence',
                    'reasoning',
                    'provider',
                ],
            ]);

        $data = $response->json('data');
        $this->assertStringContainsString('Vandalism', $data['category_name']);
        $this->assertStringContainsString('MBJB', $data['authority_name']);
        $this->assertEquals(Complaint::PRIORITY_HIGH, $data['priority']);
    }

    public function test_complaint_submission_auto_classifies_and_smart_routes_without_manual_category(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('broken_boardwalk.jpg', 800, 600)->size(800);

        $response = $this->actingAs($this->user)->post(route('complaints.store'), [
            'auto_classify' => 1,
            'category_id' => null,
            'attraction_id' => null,
            'location' => 'Tanjung Piai National Park, Pontian',
            'latitude' => 1.26428,
            'longitude' => 103.51034,
            'description' => 'Dangerous broken wooden boardwalk planks and missing railing near the sea, risk of collapse!',
            'images' => [$image],
        ]);

        $complaint = Complaint::where('user_id', $this->user->id)->latest('id')->first();
        $this->assertNotNull($complaint);
        $response->assertRedirect(route('complaints.show', $complaint));

        // Category auto-detected as Facility & Infrastructure Damage
        $facilityCategory = ComplaintCategory::where('category_name', 'like', '%Facility%')->first();
        $this->assertEquals($facilityCategory->id, $complaint->category_id);
        $this->assertEquals($facilityCategory->id, $complaint->ai_suggested_category_id);

        // Authority smart-routed to Majlis Perbandaran Pontian (MPPn)
        $mppn = Authority::where('authority_name', 'like', '%MPPn%')->first();
        $this->assertEquals($mppn->id, $complaint->authority_id);
        $this->assertEquals($mppn->id, $complaint->ai_suggested_authority_id);

        // Urgency priority marked Critical because of collapse risk
        $this->assertEquals(Complaint::PRIORITY_CRITICAL, $complaint->ai_priority);
        $this->assertNotNull($complaint->ai_triaged_at);
        $this->assertGreaterThan(70, $complaint->ai_confidence);
    }

    public function test_multilingual_chinese_and_malay_auto_classification_and_gps_routing(): void
    {
        // Chinese complaint near Iskandar Puteri GPS (without mentioning Iskandar Puteri in location)
        $resCn = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => '景区门口有人乱扔垃圾，垃圾桶全部溢出，非常脏臭。',
            'location' => 'Main Coastal Plaza',
            'latitude' => 1.4230,
            'longitude' => 103.6340,
        ]);

        $resCn->assertStatus(200);
        $this->assertStringContainsString('Littering', $resCn->json('data.category_name'));
        $this->assertStringContainsString('MBIP', $resCn->json('data.authority_name'));

        // Bahasa Melayu complaint in Muar
        $resBm = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'Terdapat ulat tiket dan caj melampau untuk tempat letak kereta pelancong di sini.',
            'location' => 'Dataran Tanjung Emas, Muar',
            'latitude' => 2.0442,
            'longitude' => 102.5689,
        ]);

        $resBm->assertStatus(200);
        $this->assertStringContainsString('Tourism Service', $resBm->json('data.category_name'));
        $this->assertStringContainsString('MPM', $resBm->json('data.authority_name'));
    }

    public function test_gemini_llm_provider_integration_and_graceful_fallback(): void
    {
        $pollutionCategory = ComplaintCategory::where('category_name', 'like', '%Pollution%')->first();
        $mdkt = Authority::where('authority_name', 'like', '%MDKT%')->first();

        config([
            'services.ai.provider' => 'gemini',
            'services.ai.gemini_api_key' => 'fake-test-key',
        ]);

        // Use Http::fakeSequence to test successful Gemini response followed by HTTP 500 fallback
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [
                                    [
                                        'text' => json_encode([
                                            'category_id' => $pollutionCategory->id,
                                            'authority_id' => $mdkt->id,
                                            'priority' => 'Critical',
                                            'confidence' => 95.5,
                                            'reasoning' => 'Illegal toxic sewage discharge detected near Kota Tinggi river.',
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ], 200)
                ->push(['error' => 'Service unavailable'], 500),
        ]);

        // 1. Successful Gemini JSON response
        $res = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'Dark chemical sewage flowing into the waterfall stream.',
            'location' => 'Kota Tinggi',
            'latitude' => 1.8324,
            'longitude' => 103.8315,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.provider', 'gemini')
            ->assertJsonPath('data.category_id', $pollutionCategory->id)
            ->assertJsonPath('data.authority_id', $mdkt->id)
            ->assertJsonPath('data.priority', 'Critical');

        // 2. Gemini 500 failure -> graceful fallback to smart_rules
        $resFallback = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'Dark chemical sewage flowing into the waterfall stream.',
            'location' => 'Kota Tinggi',
            'latitude' => 1.8324,
            'longitude' => 103.8315,
        ]);

        $resFallback->assertStatus(200)
            ->assertJsonPath('data.provider', 'smart_rules')
            ->assertJsonPath('data.category_id', $pollutionCategory->id);
    }

    public function test_admin_can_apply_ai_triage_and_run_batch_triage(): void
    {
        $complaint = Complaint::first();

        // Admin applies AI triage on a complaint
        $res = $this->actingAs($this->admin)->post(route('admin.complaints.ai_triage', $complaint), [
            'apply' => 1,
        ]);

        $res->assertRedirect();
        $complaint->refresh();
        $this->assertNotNull($complaint->ai_triaged_at);
        $this->assertNotNull($complaint->ai_priority);

        // Admin runs batch triage across database
        $batchRes = $this->actingAs($this->admin)->post(route('admin.complaints.batch_triage'));
        $batchRes->assertRedirect();

        // Admin filters by AI priority + reference search
        $filterRes = $this->actingAs($this->admin)->get(route('admin.complaints.index', [
            'priority' => $complaint->ai_priority,
            'search' => $complaint->complaint_no,
        ]));
        $filterRes->assertStatus(200);
        $filterRes->assertSee($complaint->complaint_no);
    }

    public function test_smart_rules_tolerates_common_spelling_typos(): void
    {
        config(['services.ai.provider' => 'rules']);

        // Transposition & dropped letters: "brokn", "streetligt" -> Facility & Infrastructure Damage + High
        $facilityRes = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'brokn streetligt outside dark toliet',
            'location' => 'Johor Bahru Heritage Walk',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
        ]);

        $facilityRes->assertStatus(200);
        $this->assertStringContainsString('Facility', $facilityRes->json('data.category_name'));
        $this->assertEquals(Complaint::PRIORITY_HIGH, $facilityRes->json('data.priority'));
        $this->assertGreaterThan(85, $facilityRes->json('data.confidence'));

        // Two-edit typo on long word: "grafitti" -> Vandalism & Heritage Defacement
        $vandalRes = $this->actingAs($this->user)->postJson(route('complaints.ai_analyze'), [
            'description' => 'red grafitti on old monumnt wall',
            'location' => 'Jalan Tan Hiok Nee, Johor Bahru',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
        ]);

        $vandalRes->assertStatus(200);
        $this->assertStringContainsString('Vandalism', $vandalRes->json('data.category_name'));
        $this->assertEquals(Complaint::PRIORITY_HIGH, $vandalRes->json('data.priority'));
    }
}
