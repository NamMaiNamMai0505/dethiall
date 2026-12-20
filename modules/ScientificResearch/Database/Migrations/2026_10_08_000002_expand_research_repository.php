<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scientific_research_repository_documents', function (Blueprint $table): void {
            $table->string('authors')->nullable();
            $table->string('publisher')->nullable();
            $table->unsignedSmallInteger('implementation_year')->nullable()->index();
            $table->boolean('historical_import')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('scientific_research_repository_documents', function (Blueprint $table): void {
            $table->dropColumn(['authors', 'publisher', 'implementation_year', 'historical_import']);
        });
    }
};
