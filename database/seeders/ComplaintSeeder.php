<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComplaintSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@johortourism.gov.my')->first();
        $userAhmad = DB::table('users')->where('email', 'ahmad@example.com')->first();
        $userSarah = DB::table('users')->where('email', 'sarah.lim@example.com')->first();

        $catVandalism = DB::table('complaint_categories')->where('category_name', 'like', '%Vandalism%')->value('id');
        $catLitter = DB::table('complaint_categories')->where('category_name', 'like', '%Litter%')->value('id');
        $catFacility = DB::table('complaint_categories')->where('category_name', 'like', '%Facility%')->value('id');
        $catPollution = DB::table('complaint_categories')->where('category_name', 'like', '%Pollution%')->value('id');

        $attSultanIbrahim = DB::table('tourist_attractions')->where('attraction_name', 'like', '%Sultan Ibrahim%')->first();
        $attTanjungPiai = DB::table('tourist_attractions')->where('attraction_name', 'like', '%Tanjung Piai%')->first();
        $attTanHiokNee = DB::table('tourist_attractions')->where('attraction_name', 'like', '%Tan Hiok Nee%')->first();
        $attKotaTinggi = DB::table('tourist_attractions')->where('attraction_name', 'like', '%Kota Tinggi Waterfalls%')->first();

        $mbjbAuthority = DB::table('authorities')->where('authority_name', 'like', '%MBJB%')->value('id');
        $mppnAuthority = DB::table('authorities')->where('authority_name', 'like', '%Pontian%')->value('id');
        $mdktAuthority = DB::table('authorities')->where('authority_name', 'like', '%Kota Tinggi%')->value('id');

        // Complaint 1: Resolved (Spray paint graffiti on Bukit Timbalan wall)
        $c1Id = DB::table('complaints')->insertGetId([
            'complaint_no' => 'CMP-2026-0001',
            'user_id' => $userAhmad->id,
            'category_id' => $catVandalism,
            'attraction_id' => $attSultanIbrahim?->id,
            'authority_id' => $mbjbAuthority,
            'description' => 'Red spray paint vandalism spotted along the historic stone perimeter wall of Sultan Ibrahim Building, Bukit Timbalan.',
            'location' => 'Bukit Timbalan, Jalan Bukit Timbalan, 80000 Johor Bahru',
            'latitude' => 1.4589200,
            'longitude' => 103.7618500,
            'status' => 'Resolved',
            'created_at' => now()->subDays(6),
            'updated_at' => now()->subDay(),
        ]);

        DB::table('complaint_evidence')->insert([
            [
                'complaint_id' => $c1Id,
                'file_path' => 'evidence/sample_graffiti_1.jpg',
                'file_type' => 'image/jpeg',
                'uploaded_at' => now()->subDays(6),
            ],
            [
                'complaint_id' => $c1Id,
                'file_path' => 'evidence/sample_graffiti_2.jpg',
                'file_type' => 'image/jpeg',
                'uploaded_at' => now()->subDays(6),
            ],
        ]);

        DB::table('complaint_status_histories')->insert([
            [
                'complaint_id' => $c1Id,
                'status' => 'Pending',
                'updated_by' => $userAhmad->id,
                'remarks' => 'Complaint lodged by user via JJJ Mobile Web portal.',
                'created_at' => now()->subDays(6),
            ],
            [
                'complaint_id' => $c1Id,
                'status' => 'Under Review',
                'updated_by' => $admin->id,
                'remarks' => 'Tourism officer inspected evidence photos and verified location on state heritage register.',
                'created_at' => now()->subDays(5),
            ],
            [
                'complaint_id' => $c1Id,
                'status' => 'In Progress',
                'updated_by' => $admin->id,
                'remarks' => 'Assigned to MBJB Heritage Conservation Unit. Solvent chemical wash team dispatched.',
                'created_at' => now()->subDays(3),
            ],
            [
                'complaint_id' => $c1Id,
                'status' => 'Resolved',
                'updated_by' => $admin->id,
                'remarks' => 'Graffiti safely neutralized using non-abrasive heritage solvent. Wall restored to original stone finish.',
                'created_at' => now()->subDay(),
            ],
        ]);

        DB::table('notifications')->insert([
            [
                'user_id' => $userAhmad->id,
                'complaint_id' => $c1Id,
                'message' => 'Your complaint CMP-2026-0001 (Sultan Ibrahim Building) has been verified and assigned to MBJB.',
                'is_read' => true,
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ],
            [
                'user_id' => $userAhmad->id,
                'complaint_id' => $c1Id,
                'message' => 'Great news! Your complaint CMP-2026-0001 has been marked as Resolved.',
                'is_read' => false,
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
        ]);

        // Complaint 2: In Progress (Broken Boardwalk at Tanjung Piai)
        $c2Id = DB::table('complaints')->insertGetId([
            'complaint_no' => 'CMP-2026-0002',
            'user_id' => $userSarah->id,
            'category_id' => $catFacility,
            'attraction_id' => $attTanjungPiai?->id,
            'authority_id' => $mppnAuthority,
            'description' => 'Two wooden planks on the elevated mangrove trail near the Globe Monument are cracked and pose trip hazard for senior tourists.',
            'location' => 'Taman Negara Tanjung Piai, Serkat, Pontian',
            'latitude' => 1.2642800,
            'longitude' => 103.5103400,
            'status' => 'In Progress',
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subHours(12),
        ]);

        DB::table('complaint_evidence')->insert([
            [
                'complaint_id' => $c2Id,
                'file_path' => 'evidence/sample_boardwalk_crack.jpg',
                'file_type' => 'image/jpeg',
                'uploaded_at' => now()->subDays(3),
            ],
        ]);

        DB::table('complaint_status_histories')->insert([
            [
                'complaint_id' => $c2Id,
                'status' => 'Pending',
                'updated_by' => $userSarah->id,
                'remarks' => 'Complaint lodged by tourist visiting Tanjung Piai Ramsar site.',
                'created_at' => now()->subDays(3),
            ],
            [
                'complaint_id' => $c2Id,
                'status' => 'In Progress',
                'updated_by' => $admin->id,
                'remarks' => 'Forwarded to Johor National Parks Corporation (PTNJ) & MPPn maintenance crew. Replacement cengal timber en route.',
                'created_at' => now()->subHours(12),
            ],
        ]);

        DB::table('notifications')->insert([
            [
                'user_id' => $userSarah->id,
                'complaint_id' => $c2Id,
                'message' => 'Your complaint CMP-2026-0002 has been updated to In Progress by Johor Tourism Officer.',
                'is_read' => false,
                'created_at' => now()->subHours(12),
                'updated_at' => now()->subHours(12),
            ],
        ]);

        // Complaint 3: Under Review (Overflowing bins and litter along Tan Hiok Nee Heritage Walk)
        $c3Id = DB::table('complaints')->insertGetId([
            'complaint_no' => 'CMP-2026-0003',
            'user_id' => $userAhmad->id,
            'category_id' => $catLitter,
            'attraction_id' => $attTanHiokNee?->id,
            'authority_id' => $mbjbAuthority,
            'description' => 'Commercial waste and single-use plastic cups overflowing from municipal bins blocking the historic pedestrian walkway.',
            'location' => 'Jalan Tan Hiok Nee, 80000 Johor Bahru',
            'latitude' => 1.4571000,
            'longitude' => 103.7634000,
            'status' => 'Under Review',
            'created_at' => now()->subHours(18),
            'updated_at' => now()->subHours(6),
        ]);

        DB::table('complaint_evidence')->insert([
            [
                'complaint_id' => $c3Id,
                'file_path' => 'evidence/sample_tanhioknee_trash.jpg',
                'file_type' => 'image/jpeg',
                'uploaded_at' => now()->subHours(18),
            ],
        ]);

        DB::table('complaint_status_histories')->insert([
            [
                'complaint_id' => $c3Id,
                'status' => 'Pending',
                'updated_by' => $userAhmad->id,
                'remarks' => 'Submitted by resident.',
                'created_at' => now()->subHours(18),
            ],
            [
                'complaint_id' => $c3Id,
                'status' => 'Under Review',
                'updated_by' => $admin->id,
                'remarks' => 'Reviewing waste collection schedule with SWCorp and MBJB hygiene division.',
                'created_at' => now()->subHours(6),
            ],
        ]);

        // Complaint 4: Pending (Illegal river dumping near Kota Tinggi Waterfall stream)
        $c4Id = DB::table('complaints')->insertGetId([
            'complaint_no' => 'CMP-2026-0004',
            'user_id' => $userSarah->id,
            'category_id' => $catPollution,
            'attraction_id' => $attKotaTinggi?->id,
            'authority_id' => $mdktAuthority,
            'description' => 'Disposal of construction debris and plastic tarps along the riverbank path leading towards the waterfall reserve.',
            'location' => 'KM 16, Jalan Kota Tinggi - Mersing, Kota Tinggi',
            'latitude' => 1.8324000,
            'longitude' => 103.8315000,
            'status' => 'Pending',
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        DB::table('complaint_evidence')->insert([
            [
                'complaint_id' => $c4Id,
                'file_path' => 'evidence/sample_debris_kotatinggi.jpg',
                'file_type' => 'image/jpeg',
                'uploaded_at' => now()->subHours(2),
            ],
        ]);

        DB::table('complaint_status_histories')->insert([
            [
                'complaint_id' => $c4Id,
                'status' => 'Pending',
                'updated_by' => $userSarah->id,
                'remarks' => 'New complaint received by JJJ System.',
                'created_at' => now()->subHours(2),
            ],
        ]);

        DB::table('notifications')->insert([
            [
                'user_id' => $userSarah->id,
                'complaint_id' => $c4Id,
                'message' => 'Thank you for reporting. Your complaint CMP-2026-0004 has been received and queued for review.',
                'is_read' => false,
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ],
        ]);
    }
}
