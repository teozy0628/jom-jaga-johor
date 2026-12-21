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
            $table->foreignId('parent_complaint_id')
                ->nullable()
                ->after('authority_id')
                ->constrained('complaints')
                ->nullOnDelete();

            $table->index(['status', 'category_id', 'created_at'], 'complaints_duplicate_lookup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex('complaints_duplicate_lookup_idx');
            $table->dropForeign(['parent_complaint_id']);
            $table->dropColumn('parent_complaint_id');
        });
    }
};
