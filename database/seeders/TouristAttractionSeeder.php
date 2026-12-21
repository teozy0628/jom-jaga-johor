<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TouristAttractionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $districts = DB::table('districts')->pluck('id', 'district_name');

        $attractions = [
            // Johor Bahru
            [
                'district_id' => $districts['Johor Bahru'],
                'attraction_name' => 'Sultan Ibrahim Building (Bukit Timbalan)',
                'location' => 'Bukit Timbalan, Jalan Bukit Timbalan, 80000 Johor Bahru',
                'latitude' => 1.4583600,
                'longitude' => 103.7609200,
                'description' => 'A monumental royal administrative landmark constructed in 1940 blending Saracenic and Anglo-classical architecture overlooking the Johor Strait.',
                'image_url' => 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Johor Bahru'],
                'attraction_name' => 'Istana Besar & Royal Abu Bakar Museum',
                'location' => 'Taman Istana, 80000 Johor Bahru',
                'latitude' => 1.4550100,
                'longitude' => 103.7564100,
                'description' => 'Commissioned by Sultan Sir Abu Bakar in 1866, this majestic grand palace houses royal regalia, antiquities, and Johor state treasures.',
                'image_url' => 'https://images.unsplash.com/photo-1548013146-72479768bada?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Johor Bahru'],
                'attraction_name' => 'Tan Hiok Nee Cultural & Heritage Street',
                'location' => 'Jalan Tan Hiok Nee, Bandar Johor Bahru, 80000 Johor Bahru',
                'latitude' => 1.4571400,
                'longitude' => 103.7634200,
                'description' => 'A vibrant historic street named after the Johor pioneer, featuring pre-war shophouses, traditional bakeries, antique galleries, and cultural festivities.',
                'image_url' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Johor Bahru'],
                'attraction_name' => 'Sultan Abu Bakar State Mosque',
                'location' => 'Jalan Skudai, 80000 Johor Bahru',
                'latitude' => 1.4579100,
                'longitude' => 103.7511200,
                'description' => 'Historic hilltop mosque built in 1900 featuring distinctive Victorian colonial architecture mixed with classical Moorish motifs.',
                'image_url' => 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Batu Pahat
            [
                'district_id' => $districts['Batu Pahat'],
                'attraction_name' => 'Perigi Batu Pahat (Chiseled Rock Well)',
                'location' => 'Kampung Minyak Beku, 83000 Batu Pahat',
                'latitude' => 1.7972500,
                'longitude' => 102.8938100,
                'description' => 'A historic 15th-century well chiseled by retreating Siamese soldiers upon bedrock after failing to invade Malacca; origin of the town name "Batu Pahat".',
                'image_url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Batu Pahat'],
                'attraction_name' => 'Minyak Beku Heritage Lighthouse & Coastal Pier',
                'location' => 'Pantai Minyak Beku, 83000 Batu Pahat',
                'latitude' => 1.7955800,
                'longitude' => 102.8879400,
                'description' => 'Scenic coastal promontory with a colonial lighthouse overlooking the Malacca Straits, popular for fishing and cultural heritage exploration.',
                'image_url' => 'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kluang
            [
                'district_id' => $districts['Kluang'],
                'attraction_name' => 'Kluang Heritage Railway Station & RailCoffee',
                'location' => 'Stesen Keretapi Kluang, Jalan Stesen, 86000 Kluang',
                'latitude' => 2.0338200,
                'longitude' => 103.3179100,
                'description' => 'Historic British Malaya colonial railway station opened in 1915, famous for its original charcoal-toasted bread and traditional coffee heritage.',
                'image_url' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Kluang'],
                'attraction_name' => 'Gunung Lambak Eco-Recreation Forest',
                'location' => 'Hutan Lipur Gunung Lambak, 86000 Kluang',
                'latitude' => 2.0258100,
                'longitude' => 103.3569400,
                'description' => 'A 510-metre twin-peaked mountain reserve featuring ancient primary rainforest canopy trails, suspension bridges, and diverse bird species.',
                'image_url' => 'https://images.unsplash.com/photo-1448375240586-882707db888b?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kota Tinggi
            [
                'district_id' => $districts['Kota Tinggi'],
                'attraction_name' => 'Kota Johor Lama Historical Defense Fort',
                'location' => 'Kampung Johor Lama, 81900 Kota Tinggi',
                'latitude' => 1.5844200,
                'longitude' => 104.0177500,
                'description' => 'Historic capital of the Johor Empire fortified with stone walls (Kota Batu) after the fall of Malacca in 1511, overlooking the Johor River.',
                'image_url' => 'https://images.unsplash.com/photo-1564507592333-c60657eea523?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Kota Tinggi'],
                'attraction_name' => 'Kota Tinggi Waterfalls',
                'location' => 'KM 16, Jalan Kota Tinggi - Mersing, 81900 Kota Tinggi',
                'latitude' => 1.8312400,
                'longitude' => 103.8358200,
                'description' => 'Famous cascade at the foot of Gunung Muntahak featuring natural cooling pools and lush rainforest flora, cherished since pre-war times.',
                'image_url' => 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Kota Tinggi'],
                'attraction_name' => 'Desaru Coast & Heritage Fishing Village',
                'location' => 'Desaru, 81930 Bandar Penawar, Kota Tinggi',
                'latitude' => 1.5469200,
                'longitude' => 104.2625100,
                'description' => 'A 22-kilometre pristine stretch of golden sand coastline combined with traditional coastal Malay fishing settlements and marine eco-systems.',
                'image_url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Kulai
            [
                'district_id' => $districts['Kulai'],
                'attraction_name' => 'Gunung Pulai Nature Reserve & Cascades',
                'location' => 'Gunung Pulai, 81000 Kulai',
                'latitude' => 1.6019400,
                'longitude' => 103.5441800,
                'description' => 'A protected virgin water catchment reserve standing 654 metres high with historical telecommunication towers and pristine jungle streams.',
                'image_url' => 'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Kulai'],
                'attraction_name' => 'Putuo Village Bamboo Forest & Sanctuary',
                'location' => '1488, Jalan Kampung Felda Taib Andak, 81000 Kulai',
                'latitude' => 1.7376100,
                'longitude' => 103.5964200,
                'description' => 'An enchanting 43-acre cultural sanctuary featuring magnificent bamboo groves, ancient wish trees, and spiritual art installations.',
                'image_url' => 'https://images.unsplash.com/photo-1508873696983-2df5293cb39f?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Mersing
            [
                'district_id' => $districts['Mersing'],
                'attraction_name' => 'Mersing Harbour Centre & Pulau Tioman Jetty',
                'location' => 'Jalan Abu Bakar, 86800 Mersing',
                'latitude' => 2.4335400,
                'longitude' => 103.8415200,
                'description' => 'The vibrant historic maritime gateway connecting the mainland to Pulau Tioman, Pulau Rawa, and the Sultan Iskandar Marine Park.',
                'image_url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Mersing'],
                'attraction_name' => 'Pantai Penyabong Heritage Fishermen Bay',
                'location' => 'Kampung Penyabong, 86900 Mersing',
                'latitude' => 2.6481200,
                'longitude' => 103.7523400,
                'description' => 'Idyllic coastal bay famed for traditional wooden jetties, rocky outcrop formations, and fresh local seafood heritage.',
                'image_url' => 'https://images.unsplash.com/photo-1519046904884-53103b34b206?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Muar
            [
                'district_id' => $districts['Muar'],
                'attraction_name' => 'Muar Royal Heritage Walk & Pre-War Architecture',
                'location' => 'Jalan Maharani & Jalan Bentayan, 84000 Muar',
                'latitude' => 2.0468400,
                'longitude' => 102.5646200,
                'description' => 'Bandar Maharani Bandar Diraja, boasting beautifully conserved 1920s Art Deco and classical Straits shophouse architecture and street art.',
                'image_url' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Muar'],
                'attraction_name' => 'Tanjung Emas Waterfront & Sultan Ismail Esplanade',
                'location' => 'Taman Tanjung Emas, Jalan Peteri, 84000 Muar',
                'latitude' => 2.0442100,
                'longitude' => 102.5558100,
                'description' => 'A royal riverfront park where the Muar River meets the Malacca Straits, adorned with manicured gardens and river cruise facilities.',
                'image_url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Pontian
            [
                'district_id' => $districts['Pontian'],
                'attraction_name' => 'Tanjung Piai National Park (Southernmost Tip of Mainland Asia)',
                'location' => 'Taman Negara Johor Tanjung Piai, Mukim Serkat, 82030 Pontian',
                'latitude' => 1.2683200,
                'longitude' => 103.5112400,
                'description' => 'The definitive Southernmost Tip of Mainland Asia featuring an iconic globe monument and an internationally designated Ramsar mangrove wetland.',
                'image_url' => 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Pontian'],
                'attraction_name' => 'Pulau Kukup Mangrove National Park',
                'location' => 'Pulau Kukup, 82300 Pontian',
                'latitude' => 1.3249100,
                'longitude' => 103.4258200,
                'description' => 'One of the world’s largest uninhabited mangrove islands, equipped with elevated wooden trails and observation towers above tidal mudflats.',
                'image_url' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Segamat
            [
                'district_id' => $districts['Segamat'],
                'attraction_name' => 'Air Terjun Sungai Bantang (Bekok)',
                'location' => 'Hutan Simpan Labis, 85400 Bekok, Segamat',
                'latitude' => 2.3318400,
                'longitude' => 103.1539200,
                'description' => 'A tranquil forest reserve with crystal-clear tiered waterfalls, camping spots, and gateway to the ancient Endau-Rompin rainforest.',
                'image_url' => 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Segamat'],
                'attraction_name' => 'Dataran Segamat & Historical Clock Tower',
                'location' => 'Dataran Segamat, Bandar Baru Segamat, 85000 Segamat',
                'latitude' => 2.5094200,
                'longitude' => 102.8158100,
                'description' => 'Historic civic square featuring the royal ceremonial clock tower and commemorative monuments honoring Segamat heritage.',
                'image_url' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Tangkak
            [
                'district_id' => $districts['Tangkak'],
                'attraction_name' => 'Gunung Ledang National Park (Sagil Entrance)',
                'location' => 'Batu 26, Jalan Segamat, 84020 Sagil, Tangkak',
                'latitude' => 2.3469200,
                'longitude' => 102.6258400,
                'description' => 'Legendary Mount Ophir (1,276 m) steeped in Malay classical folklore of Puteri Gunung Ledang, boasting diverse flora and waterfalls.',
                'image_url' => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'district_id' => $districts['Tangkak'],
                'attraction_name' => 'Tangkak Cultural Textile & Heritage Quarter',
                'location' => 'Pusat Perniagaan Tangkak, 84900 Tangkak',
                'latitude' => 2.2673100,
                'longitude' => 102.5453200,
                'description' => 'Famous cultural market town renowned throughout Malaysia for heritage fabric weaving, batik collections, and traditional local cuisine.',
                'image_url' => 'https://images.unsplash.com/photo-1528459801416-a9e53bbf4e17?auto=format&fit=crop&w=800&q=80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('tourist_attractions')->insert($attractions);
    }
}
