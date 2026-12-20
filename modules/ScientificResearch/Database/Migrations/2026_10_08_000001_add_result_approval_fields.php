<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scientific_research_results', function (Blueprint $table): void {
            $table->foreignId('council_id')->nullable()->constrained('scientific_research_councils')->nullOnDelete();
            $table->text('council_conclusion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scientific_research_results', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('council_id');
            $table->dropColumn('council_conclusion');
        });
    }
};
