<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tourist_attractions', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        $coordsByName = [
            'Sultan Ibrahim Building (Bukit Timbalan)' => [1.4583600, 103.7609200],
            'Istana Besar & Royal Abu Bakar Museum' => [1.4550100, 103.7564100],
            'Tan Hiok Nee Cultural & Heritage Street' => [1.4571400, 103.7634200],
            'Sultan Abu Bakar State Mosque' => [1.4579100, 103.7511200],
            'Perigi Batu Pahat (Chiseled Rock Well)' => [1.7972500, 102.8938100],
            'Minyak Beku Heritage Lighthouse & Coastal Pier' => [1.7955800, 102.8879400],
            'Kluang Heritage Railway Station & RailCoffee' => [2.0338200, 103.3179100],
            'Gunung Lambak Eco-Recreation Forest' => [2.0258100, 103.3569400],
            'Kota Johor Lama Historical Defense Fort' => [1.5844200, 104.0177500],
            'Kota Tinggi Waterfalls' => [1.8312400, 103.8358200],
            'Desaru Coast & Heritage Fishing Village' => [1.5469200, 104.2625100],
            'Gunung Pulai Nature Reserve & Cascades' => [1.6019400, 103.5441800],
            'Putuo Village Bamboo Forest & Sanctuary' => [1.7376100, 103.5964200],
            'Mersing Harbour Centre & Pulau Tioman Jetty' => [2.4335400, 103.8415200],
            'Pantai Penyabong Heritage Fishermen Bay' => [2.6481200, 103.7523400],
            'Muar Royal Heritage Walk & Pre-War Architecture' => [2.0468400, 102.5646200],
            'Tanjung Emas Waterfront & Sultan Ismail Esplanade' => [2.0442100, 102.5558100],
            'Tanjung Piai National Park (Southernmost Tip of Mainland Asia)' => [1.2683200, 103.5112400],
            'Pulau Kukup Mangrove National Park' => [1.3249100, 103.4258200],
            'Air Terjun Sungai Bantang (Bekok)' => [2.3318400, 103.1539200],
            'Dataran Segamat & Historical Clock Tower' => [2.5094200, 102.8158100],
            'Gunung Ledang National Park (Sagil Entrance)' => [2.3469200, 102.6258400],
            'Tangkak Cultural Textile & Heritage Quarter' => [2.2673100, 102.5453200],
        ];

        foreach ($coordsByName as $name => [$lat, $lng]) {
            DB::table('tourist_attractions')
                ->where('attraction_name', $name)
                ->whereNull('latitude')
                ->update([
                    'latitude' => $lat,
                    'longitude' => $lng,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tourist_attractions', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
