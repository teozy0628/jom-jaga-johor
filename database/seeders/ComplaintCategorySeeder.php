<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComplaintCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'category_name' => 'Vandalism & Heritage Defacement',
                'description' => 'Graffiti, physical defacement, scratched plaques, or deliberate damage to historical monuments, cultural artifacts, and heritage buildings.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Littering & Waste Management',
                'description' => 'Uncollected garbage, overflowing refuse bins, discarded plastic waste, and unsanitary beach or forest trails.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Facility & Infrastructure Damage',
                'description' => 'Broken timber walkways, missing railings, damaged public restrooms, faulty directional signage, and unlit heritage streetlamps.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Environmental Pollution',
                'description' => 'Illegal sewage discharge, water pollution in tourist waterways, chemical dumping, and open burning near nature parks.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Overcrowding & Safety Hazards',
                'description' => 'Blocked fire escape routes, dangerously compromised structural integrity, uncovered drain pits, and lack of crowd flow barriers.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Tourism Service & Pricing Malpractice',
                'description' => 'Illegal touting, exorbitant unauthorized parking charges, unlicensed guiding, and misleading fee collections.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('complaint_categories')->upsert($categories, ['category_name'], ['description', 'updated_at']);
    }
}
