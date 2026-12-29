<?php

use Database\Seeders\TouristAttractionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Refresh the 23 curated Johor attraction photos in place without touching foreign keys.
     */
    public function up(): void
    {
        if (
            Schema::hasTable('districts')
            && Schema::hasTable('tourist_attractions')
            && DB::table('districts')->count() >= 10
        ) {
            (new TouristAttractionSeeder())->run();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left non-destructive; curated photos remain intact.
    }
};
