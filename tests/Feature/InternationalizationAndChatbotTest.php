<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\User;
use App\Services\AI\MultilingualTranslationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternationalizationAndChatbotTest extends TestCase
{
    protected User $admin;
    protected User $tourist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'admin')->first();
        $this->tourist = User::where('role', 'user')->first();
    }

    public function test_multilingual_language_detection_for_zh_ja_ko_ms_en(): void
    {
        $translator = app(MultilingualTranslationService::class);

        $this->assertEquals('zh', $translator->detectLanguage('我在这边看到有路灯坏了，请派人修理。'));
        $this->assertEquals('ja', $translator->detectLanguage('観光地の街灯が壊れて危険です。'));
        $this->assertEquals('ko', $translator->detectLanguage('관광지 가로등이 고장 났어요.'));
        $this->assertEquals('ms', $translator->detectLanguage('Lampu jalan rosak dan sampah melimpah di sini.'));
        $this->assertEquals('en', $translator->detectLanguage('Broken streetlight near the heritage square.'));
    }

    public function test_tourist_complaint_auto_translates_to_malay_and_officer_reply_translates_back(): void
    {
        Storage::fake('public');
        $img = UploadedFile::fake()->image('chinese_report.jpg', 640, 480);

        // 1. Chinese tourist lodges complaint
        $this->actingAs($this->tourist)->post(route('complaints.store'), [
            'auto_classify' => 1,
            'location' => 'Jalan Tan Hiok Nee, Johor Bahru',
            'latitude' => 1.4571,
            'longitude' => 103.7634,
            'description' => '陈旭年文化街古迹墙面发现喷漆涂鸦破坏。',
            'images' => [$img],
        ])->assertRedirect();

        $complaint = Complaint::where('user_id', $this->tourist->id)->latest('id')->first();
        $this->assertNotNull($complaint);
        $this->assertEquals('zh', $complaint->source_language);
        $this->assertNotEmpty($complaint->translated_description_ms);
        $this->assertStringContainsString('grafiti', strtolower($complaint->translated_description_ms));

        // 2. Admin page displays both original Chinese text and Bahasa Melayu translation for PBT
        $adminShow = $this->actingAs($this->admin)->get(route('admin.complaints.show', $complaint));
        $adminShow->assertStatus(200);
        $adminShow->assertSee('陈旭年文化街古迹墙面发现喷漆涂鸦破坏');
        $adminShow->assertSee('Terjemahan Automatik AI (Bahasa Melayu Rasmi untuk PBT)', false);

        // 3. Council officer replies in Standard Bahasa Melayu & resolves complaint
        $this->actingAs($this->admin)->post(route('admin.complaints.status', $complaint), [
            'status' => Complaint::STATUS_RESOLVED,
            'remarks' => 'Pasukan MBJB telah membersihkan contengan grafiti dan dicat semula.',
        ])->assertRedirect();

        $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)->latest('id')->first();
        $this->assertEquals('zh', $history->target_language);
        $this->assertNotEmpty($history->translated_remarks);
        $this->assertStringContainsString('市议会', $history->translated_remarks);

        // 4. Tourist receives native Chinese status notification
        $notif = Notification::where('complaint_id', $complaint->id)->latest('id')->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('【进度更新】', $notif->message);
        $this->assertStringContainsString($complaint->complaint_no, $notif->message);

        // 5. Public tracker shows AI auto-translated reply
        $this->get(route('complaints.track', ['reference' => $complaint->complaint_no]))
            ->assertStatus(200)
            ->assertSee($history->translated_remarks);
    }

    public function test_japanese_and_korean_complaints_detect_and_translate_to_malay(): void
    {
        Storage::fake('public');

        $this->actingAs($this->tourist)->post(route('complaints.store'), [
            'auto_classify' => 1,
            'location' => 'Istana Besar, Johor Bahru',
            'latitude' => 1.4547,
            'longitude' => 103.7561,
            'description' => '歴史的建造物の壁に落書きがあります。',
            'images' => [UploadedFile::fake()->image('ja.jpg', 400, 400)],
        ])->assertRedirect();

        $jaComplaint = Complaint::where('user_id', $this->tourist->id)->latest('id')->first();
        $this->assertEquals('ja', $jaComplaint->source_language);
        $this->assertStringContainsString('grafiti', strtolower($jaComplaint->translated_description_ms));

        $this->actingAs($this->tourist)->post(route('complaints.store'), [
            'auto_classify' => 1,
            'location' => 'Legoland Entrance, Iskandar Puteri',
            'latitude' => 1.4270,
            'longitude' => 103.6290,
            'description' => '가로등 고장 및 쓰레기가 너무 많습니다.',
            'images' => [UploadedFile::fake()->image('ko.jpg', 400, 400)],
        ])->assertRedirect();

        $koComplaint = Complaint::where('user_id', $this->tourist->id)->latest('id')->first();
        $this->assertEquals('ko', $koComplaint->source_language);
        $this->assertStringContainsString('lampu jalan', strtolower($koComplaint->translated_description_ms));
    }

    public function test_ai_tourism_chatbot_answers_attraction_questions_and_creates_conversational_ticket(): void
    {
        Storage::fake('public');

        // 1. Homepage renders floating chatbot UI
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('jjjChatbotRoot', false)
            ->assertSee('jjjChatbot()', false);

        // 2. Tourism attraction Q&A ("陈旭年文化街几点关门？")
        $qaResponse = $this->postJson(route('chatbot.message'), [
            'message' => '陈旭年文化街几点关门？',
        ]);

        $qaResponse->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'intent' => 'attraction_info',
                'language' => 'zh',
            ])
            ->assertJsonStructure([
                'suggestions' => [['label', 'prompt']],
            ]);
        $this->assertStringContainsString('09:00', $qaResponse->json('reply'));

        // 2b. Malay tourism query detection & general help fallback with clickable suggestions
        $msQaResponse = $this->postJson(route('chatbot.message'), [
            'message' => 'Bila Jalan Tan Hiok Nee tutup?',
        ]);
        $msQaResponse->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'intent' => 'attraction_info',
                'language' => 'ms',
            ])
            ->assertJsonStructure([
                'suggestions' => [['label', 'prompt']],
            ]);

        $helpResponse = $this->postJson(route('chatbot.message'), [
            'message' => 'hello there',
        ]);
        $helpResponse->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'intent' => 'general_help',
            ])
            ->assertJsonStructure([
                'suggestions' => [['label', 'prompt']],
            ]);

        // 3. Conversational repair prompt ("我在这边看到有路灯坏了")
        $repairPrompt = $this->postJson(route('chatbot.message'), [
            'message' => '我在这边看到有路灯坏了',
        ]);

        $repairPrompt->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'intent' => 'report_intake',
                'language' => 'zh',
            ])
            ->assertJsonStructure([
                'draft' => ['description', 'category_id', 'category_name', 'authority_name', 'priority'],
            ]);

        // 4. Authenticated visitor submits ticket directly inside chatbot
        $category = ComplaintCategory::where('category_name', 'like', '%Facility%')->first() ?? ComplaintCategory::first();

        $chatSubmit = $this->actingAs($this->tourist)->postJson(route('chatbot.report'), [
            'description' => '我在这边看到有路灯坏了，晚上很黑很危险。',
            'location' => 'Jalan Tan Hiok Nee Junction',
            'category_id' => $category->id,
            'latitude' => 1.4572,
            'longitude' => 103.7635,
            'images' => [UploadedFile::fake()->image('broken_lamp.jpg', 500, 500)],
        ]);

        $chatSubmit->assertStatus(201)
            ->assertJson([
                'status' => 'ok',
                'source_language' => 'zh',
            ]);

        $complaintNo = $chatSubmit->json('complaint_no');
        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{4,}$/', $complaintNo);
        $this->assertDatabaseHas('complaints', [
            'complaint_no' => $complaintNo,
            'source_language' => 'zh',
        ]);
    }
}
