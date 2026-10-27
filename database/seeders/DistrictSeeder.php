<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $districts = [
            ['district_name' => 'Johor Bahru', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Batu Pahat', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Kluang', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Kota Tinggi', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Kulai', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Mersing', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Muar', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Pontian', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Segamat', 'created_at' => now(), 'updated_at' => now()],
            ['district_name' => 'Tangkak', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('districts')->upsert($districts, ['district_name'], ['updated_at']);
    }
}
