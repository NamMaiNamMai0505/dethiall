<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lms_questions', 'essay_exam_questions'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'difficulty')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->string('difficulty', 30)->nullable()->index());
            }
        }
    }

    public function down(): void
    {
        // Không drop: cột có thể đã tồn tại trước migration này (up() bỏ qua
        // khi cột đã có), rollback sẽ xoá mất dữ liệu không do migration tạo.
    }
};
