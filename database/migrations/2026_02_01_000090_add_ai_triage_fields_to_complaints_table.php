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
            $table->foreignId('ai_suggested_category_id')
                ->nullable()
                ->after('authority_id')
                ->constrained('complaint_categories')
                ->nullOnDelete();

            $table->foreignId('ai_suggested_authority_id')
                ->nullable()
                ->after('ai_suggested_category_id')
                ->constrained('authorities')
                ->nullOnDelete();

            $table->enum('ai_priority', ['Low', 'Medium', 'High', 'Critical'])
                ->nullable()
                ->after('ai_suggested_authority_id')
                ->index();

            $table->decimal('ai_confidence', 5, 2)
                ->nullable()
                ->after('ai_priority');

            $table->text('ai_reasoning')
                ->nullable()
                ->after('ai_confidence');

            $table->string('ai_provider', 50)
                ->nullable()
                ->after('ai_reasoning');

            $table->timestamp('ai_triaged_at')
                ->nullable()
                ->after('ai_provider');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ai_suggested_category_id');
            $table->dropConstrainedForeignId('ai_suggested_authority_id');
            $table->dropColumn([
                'ai_priority',
                'ai_confidence',
                'ai_reasoning',
                'ai_provider',
                'ai_triaged_at',
            ]);
        });
    }
};
