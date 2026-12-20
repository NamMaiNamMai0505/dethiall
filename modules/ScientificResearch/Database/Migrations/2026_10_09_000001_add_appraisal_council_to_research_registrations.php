<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scientific_research_registrations', function (Blueprint $table): void {
            $table->foreignId('appraisal_council_id')->nullable()
                ->constrained('scientific_research_councils')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scientific_research_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('appraisal_council_id');
        });
    }
};
