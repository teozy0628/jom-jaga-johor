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
        Schema::table('complaint_evidence', function (Blueprint $table) {
            $table->enum('stage', ['before', 'after'])->default('before')->after('file_type');
            $table->foreignId('uploaded_by')->nullable()->after('stage')->constrained('users')->nullOnDelete();
            $table->string('caption')->nullable()->after('uploaded_by');

            $table->index(['complaint_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaint_evidence', function (Blueprint $table) {
            $table->dropIndex(['complaint_id', 'stage']);
            $table->dropForeign(['uploaded_by']);
            $table->dropColumn(['stage', 'uploaded_by', 'caption']);
        });
    }
};
