<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_organization_actions') && ! Schema::hasColumn('exam_organization_actions', 'graded_papers')) {
            Schema::table('exam_organization_actions', function (Blueprint $table): void {
                $table->unsignedInteger('graded_papers')->nullable()->after('converted_hours');
            });
        }
        if (Schema::hasTable('exam_organization_candidates') && ! Schema::hasColumn('exam_organization_candidates', 'grader_action_id')) {
            Schema::table('exam_organization_candidates', function (Blueprint $table): void {
                $table->foreignId('grader_action_id')->nullable()->after('packet_number')->constrained('exam_organization_actions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exam_organization_candidates') && Schema::hasColumn('exam_organization_candidates', 'grader_action_id')) {
            Schema::table('exam_organization_candidates', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('grader_action_id');
            });
        }
        if (Schema::hasTable('exam_organization_actions') && Schema::hasColumn('exam_organization_actions', 'graded_papers')) {
            Schema::table('exam_organization_actions', function (Blueprint $table): void {
                $table->dropColumn('graded_papers');
            });
        }
    }
};
