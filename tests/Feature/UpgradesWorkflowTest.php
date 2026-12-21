<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintEvidence;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpgradesWorkflowTest extends TestCase
{
    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'admin')->first();
        $this->regularUser = User::where('role', 'user')->first();
    }

    public function test_admin_dashboard_includes_gis_hotspot_map_and_sla_kpi(): void
    {
        $category = ComplaintCategory::first();

        $overdueCritical = Complaint::create([
            'complaint_no' => Complaint::generateComplaintNo(),
            'user_id' => $this->regularUser->id,
            'category_id' => $category->id,
            'ai_priority' => Complaint::PRIORITY_CRITICAL,
            'description' => 'Overdue critical monument crack for GIS map test',
            'location' => 'Dataran Bandaraya JB',
            'latitude' => 1.4621000,
            'longitude' => 103.7488000,
            'status' => Complaint::STATUS_PENDING,
        ]);
        $overdueCritical->created_at = now()->subHours(30);
        $overdueCritical->save();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('johorHotspotMap', false);
        $response->assertSee('Johor-Wide GIS Hotspot', false);
        $response->assertSee($overdueCritical->complaint_no, false);
        $response->assertSee('SLA Overdue', false);
    }

    public function test_trilingual_switcher_updates_locale_across_en_ms_zh(): void
    {
        $this->get(route('locale.switch', 'ms'))->assertRedirect();
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Tahun Melawat Johor 2026', false)
            ->assertSee('Utama', false)
            ->assertSee('Cara Jom Jaga Johor Berfungsi', false);
        $this->get(route('attractions.index'))
            ->assertStatus(200)
            ->assertSee('Direktori Tarikan Pelancong Johor', false);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Papan Pemuka Aduan', false);

        $this->get(route('locale.switch', 'zh'))->assertRedirect();
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('2026 柔佛旅游年', false)
            ->assertSee('首页', false)
            ->assertSee('Jom Jaga Johor 如何运作', false);
        $this->get(route('attractions.index'))
            ->assertStatus(200)
            ->assertSee('柔佛旅游景点与古迹名录', false);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('旅游投诉与全州态势分析看板', false);

        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Johor Tourism Year 2026', false);

        $this->get(route('locale.switch', 'fr'))->assertStatus(404);
    }

    public function test_before_and_after_restoration_photos_workflow_on_resolve_and_public_track(): void
    {
        Storage::fake('public');

        $category = ComplaintCategory::first();
        $beforeImg = UploadedFile::fake()->image('before_damage.jpg', 640, 480);

        $this->actingAs($this->regularUser)->post(route('complaints.store'), [
            'category_id' => $category->id,
            'location' => 'Sultan Ibrahim Building',
            'latitude' => 1.4581000,
            'longitude' => 103.7609000,
            'description' => 'Paint graffiti on historical pillar facing main road.',
            'images' => [$beforeImg],
        ])->assertRedirect();

        $complaint = Complaint::where('user_id', $this->regularUser->id)->latest('id')->first();
        $this->assertNotNull($complaint);
        $this->assertCount(1, $complaint->beforeEvidence);
        $this->assertCount(0, $complaint->afterEvidence);

        $afterImg = UploadedFile::fake()->image('after_restored.jpg', 640, 480);

        $this->actingAs($this->admin)->post(route('admin.complaints.status', $complaint), [
            'status' => Complaint::STATUS_RESOLVED,
            'remarks' => 'Heritage facade cleaned and repainted by council conservation crew.',
            'resolution_caption' => 'Facade fully restored by MBJB',
            'after_images' => [$afterImg],
        ])->assertRedirect();

        $complaint->refresh();
        $this->assertEquals(Complaint::STATUS_RESOLVED, $complaint->status);
        $this->assertCount(1, $complaint->beforeEvidence);
        $this->assertCount(1, $complaint->afterEvidence);

        $afterEvidence = $complaint->afterEvidence->first();
        $this->assertEquals(ComplaintEvidence::STAGE_AFTER, $afterEvidence->stage);
        $this->assertEquals($this->admin->id, $afterEvidence->uploaded_by);
        $this->assertEquals('Facade fully restored by MBJB', $afterEvidence->caption);
        Storage::disk('public')->assertExists($afterEvidence->file_path);

        // Verify public /track displays Before & After comparison
        $trackResponse = $this->get(route('complaints.track', ['reference' => $complaint->complaint_no]));
        $trackResponse->assertStatus(200);
        $trackResponse->assertSee('Before &amp; After Restoration Evidence', false);
        $trackResponse->assertSee('Facade fully restored by MBJB', false);
        $trackResponse->assertSee('Restoration Verified', false);
    }

    public function test_sla_overdue_detection_and_admin_filter(): void
    {
        $category = ComplaintCategory::first();

        $criticalOverdue = Complaint::create([
            'complaint_no' => Complaint::generateComplaintNo(),
            'user_id' => $this->regularUser->id,
            'category_id' => $category->id,
            'ai_priority' => Complaint::PRIORITY_CRITICAL,
            'description' => 'Critical overdue safety hazard >24h',
            'location' => 'Muar Jetty',
            'latitude' => 2.0450000,
            'longitude' => 102.5670000,
            'status' => Complaint::STATUS_PENDING,
        ]);
        $criticalOverdue->created_at = now()->subHours(26);
        $criticalOverdue->save();

        $highWithinSla = Complaint::create([
            'complaint_no' => Complaint::generateComplaintNo(),
            'user_id' => $this->regularUser->id,
            'category_id' => $category->id,
            'ai_priority' => Complaint::PRIORITY_HIGH,
            'description' => 'High priority within 48h SLA window',
            'location' => 'Kluang Station',
            'latitude' => 2.0330000,
            'longitude' => 103.3170000,
            'status' => Complaint::STATUS_IN_PROGRESS,
        ]);
        $highWithinSla->created_at = now()->subHours(12);
        $highWithinSla->save();

        $criticalResolved = Complaint::create([
            'complaint_no' => Complaint::generateComplaintNo(),
            'user_id' => $this->regularUser->id,
            'category_id' => $category->id,
            'ai_priority' => Complaint::PRIORITY_CRITICAL,
            'description' => 'Already resolved critical complaint',
            'location' => 'Tanjung Piai',
            'latitude' => 1.2680000,
            'longitude' => 103.5100000,
            'status' => Complaint::STATUS_RESOLVED,
        ]);
        $criticalResolved->created_at = now()->subHours(72);
        $criticalResolved->save();

        $this->assertTrue($criticalOverdue->isSlaBreached());
        $this->assertGreaterThanOrEqual(2, $criticalOverdue->sla_overdue_hours);
        $this->assertFalse($highWithinSla->isSlaBreached());
        $this->assertFalse($criticalResolved->isSlaBreached());

        $filteredResponse = $this->actingAs($this->admin)
            ->get(route('admin.complaints.index', ['sla_overdue' => 1]));

        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee($criticalOverdue->complaint_no);
        $filteredResponse->assertDontSee($highWithinSla->complaint_no);
        $filteredResponse->assertDontSee($criticalResolved->complaint_no);
    }

    public function test_duplicate_detection_endpoint_and_automatic_clustering(): void
    {
        Storage::fake('public');

        $categories = ComplaintCategory::orderBy('id')->take(2)->get();
        $catA = $categories[0];
        $catB = $categories[1] ?? $categories[0];

        $master = Complaint::create([
            'complaint_no' => Complaint::generateComplaintNo(),
            'user_id' => $this->regularUser->id,
            'category_id' => $catA->id,
            'description' => 'Broken wooden handrail on boardwalk',
            'location' => 'Tanjung Piai Boardwalk',
            'latitude' => 1.2680000,
            'longitude' => 103.5100000,
            'status' => Complaint::STATUS_UNDER_REVIEW,
        ]);

        // 1. Live duplicate check ~22m away, same category, within 48h -> found: true
        $checkHit = $this->actingAs($this->regularUser)->postJson(route('complaints.check_duplicates'), [
            'latitude' => 1.2682000,
            'longitude' => 103.5100000,
            'category_id' => $catA->id,
        ]);
        $checkHit->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'found' => true,
                'master' => [
                    'complaint_no' => $master->complaint_no,
                ],
            ]);

        // 2. Live duplicate check >500m away -> found: false
        $this->actingAs($this->regularUser)->postJson(route('complaints.check_duplicates'), [
            'latitude' => 1.2750000,
            'longitude' => 103.5100000,
            'category_id' => $catA->id,
        ])->assertStatus(200)->assertJson(['found' => false]);

        // 3. Different category within 22m -> found: false
        if ($catB->id !== $catA->id) {
            $this->actingAs($this->regularUser)->postJson(route('complaints.check_duplicates'), [
                'latitude' => 1.2682000,
                'longitude' => 103.5100000,
                'category_id' => $catB->id,
            ])->assertStatus(200)->assertJson(['found' => false]);
        }

        // 4. Submitting duplicate complaint links automatically to master complaint
        $dupImg = UploadedFile::fake()->image('dup_handrail.jpg', 500, 500);
        $submitRes = $this->actingAs($this->regularUser)->post(route('complaints.store'), [
            'category_id' => $catA->id,
            'location' => 'Tanjung Piai Boardwalk Section 2',
            'latitude' => 1.2682000,
            'longitude' => 103.5100000,
            'description' => 'Same boardwalk wooden handrail collapsed near signboard.',
            'images' => [$dupImg],
        ]);

        $clusteredComplaint = Complaint::where('parent_complaint_id', $master->id)->latest('id')->first();
        $this->assertNotNull($clusteredComplaint);
        $submitRes->assertRedirect(route('complaints.show', $clusteredComplaint));
        $submitRes->assertSessionHas('info');

        $master->refresh();
        $this->assertCount(1, $master->duplicates);
    }
}
