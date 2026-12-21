<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('source_language', 12)->default('en')->after('description');
            $table->text('translated_description_ms')->nullable()->after('source_language');
        });

        Schema::table('complaint_status_histories', function (Blueprint $table) {
            $table->text('translated_remarks')->nullable()->after('remarks');
            $table->string('target_language', 12)->nullable()->after('translated_remarks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn(['source_language', 'translated_description_ms']);
        });

        Schema::table('complaint_status_histories', function (Blueprint $table) {
            $table->dropColumn(['translated_remarks', 'target_language']);
        });
    }
};
