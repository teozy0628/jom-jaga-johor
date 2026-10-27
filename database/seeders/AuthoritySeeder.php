<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthoritySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $districts = DB::table('districts')->pluck('id', 'district_name');

        $authorities = [
            // Johor Bahru
            [
                'district_id' => $districts['Johor Bahru'],
                'authority_name' => 'Majlis Bandaraya Johor Bahru (MBJB)',
                'contact_info' => "Hotline: 1300-88-0186\nEmail: aduan@mbjb.gov.my\nPortal: https://www.mbjb.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Johor Bahru'],
                'authority_name' => 'Majlis Bandaraya Iskandar Puteri (MBIP)',
                'contact_info' => "Hotline: 1300-80-5000\nEmail: aduan@mbip.gov.my\nPortal: https://www.mbip.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Johor Bahru'],
                'authority_name' => 'Majlis Bandaraya Pasir Gudang (MBPG)',
                'contact_info' => "Hotline: 07-254 7777\nEmail: aduan@mbpg.gov.my\nPortal: https://www.mbpg.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Batu Pahat
            [
                'district_id' => $districts['Batu Pahat'],
                'authority_name' => 'Majlis Perbandaran Batu Pahat (MPBP)',
                'contact_info' => "Hotline: 07-434 1045\nEmail: aduan@mpbp.gov.my\nPortal: https://www.mpbp.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Batu Pahat'],
                'authority_name' => 'Majlis Daerah Yong Peng (MDYP)',
                'contact_info' => "Hotline: 07-467 1222\nEmail: aduan@mdyp.gov.my\nPortal: https://www.mdyp.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kluang
            [
                'district_id' => $districts['Kluang'],
                'authority_name' => 'Majlis Perbandaran Kluang (MPK)',
                'contact_info' => "Hotline: 07-777 1400\nEmail: aduan@mpk.gov.my\nPortal: https://www.mpkluang.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Kluang'],
                'authority_name' => 'Majlis Daerah Simpang Renggam (MDSR)',
                'contact_info' => "Hotline: 07-755 1300\nEmail: aduan@mdsr.gov.my\nPortal: https://www.mdsr.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kota Tinggi
            [
                'district_id' => $districts['Kota Tinggi'],
                'authority_name' => 'Majlis Daerah Kota Tinggi (MDKT)',
                'contact_info' => "Hotline: 07-883 4444\nEmail: aduan@mdkt.gov.my\nPortal: https://www.mdkt.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kulai
            [
                'district_id' => $districts['Kulai'],
                'authority_name' => 'Majlis Perbandaran Kulai (MPKu)',
                'contact_info' => "Hotline: 07-663 7755\nEmail: aduan@mpkulai.gov.my\nPortal: https://www.mpkulai.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Mersing
            [
                'district_id' => $districts['Mersing'],
                'authority_name' => 'Majlis Daerah Mersing (MDM)',
                'contact_info' => "Hotline: 07-798 1255\nEmail: aduan@mdmersing.gov.my\nPortal: https://www.mdmersing.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Muar
            [
                'district_id' => $districts['Muar'],
                'authority_name' => 'Majlis Perbandaran Muar (MPM)',
                'contact_info' => "Hotline: 07-952 1010\nEmail: aduan@mpmuar.gov.my\nPortal: https://www.mpmuar.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Pontian
            [
                'district_id' => $districts['Pontian'],
                'authority_name' => 'Majlis Perbandaran Pontian (MPPn)',
                'contact_info' => "Hotline: 07-687 1442\nEmail: aduan@mppn.gov.my\nPortal: https://www.mppn.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Segamat
            [
                'district_id' => $districts['Segamat'],
                'authority_name' => 'Majlis Perbandaran Segamat (MPS)',
                'contact_info' => "Hotline: 07-931 4444\nEmail: aduan@mps.gov.my\nPortal: https://www.mps.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Segamat'],
                'authority_name' => 'Majlis Daerah Labis (MDL)',
                'contact_info' => "Hotline: 07-925 1781\nEmail: aduan@mdlabis.gov.my\nPortal: https://www.mdlabis.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Tangkak
            [
                'district_id' => $districts['Tangkak'],
                'authority_name' => 'Majlis Daerah Tangkak (MDT)',
                'contact_info' => "Hotline: 07-978 1261\nEmail: aduan@mdtangkak.gov.my\nPortal: https://www.mdtangkak.gov.my",
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('authorities')->insert($authorities);
    }
}
