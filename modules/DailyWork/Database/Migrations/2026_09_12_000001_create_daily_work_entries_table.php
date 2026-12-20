<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_work_entries', function (Blueprint $table): void {
            $table->id();
            $table->date('work_date')->index();
            $table->string('type', 20)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('task', 500);
            $table->string('commander')->nullable()->index();
            $table->string('result', 100)->nullable()->index();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_date', 'type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_work_entries');
    }
};
