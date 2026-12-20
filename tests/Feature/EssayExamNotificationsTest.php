<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\EssayExam\Controllers\EssayExamController;
use Modules\EssayExam\Models\EssayExam;
use ReflectionMethod;
use Tests\TestCase;

class EssayExamNotificationsTest extends TestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    public function test_each_review_stage_notifies_its_reviewers_and_final_outcomes_notify_the_teacher(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedBigInteger('instructor_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('instructors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('essay_exams', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('title');
            $table->unsignedBigInteger('created_by_user_id');
            $table->string('return_note')->nullable();
            $table->timestamps();
        });
        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('module');
            $table->string('action');
            $table->string('type');
            $table->string('title');
            $table->text('message');
            $table->string('url')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Teacher', 'unit_id' => 10],
            ['id' => 2, 'name' => 'Faculty', 'unit_id' => 10],
            ['id' => 3, 'name' => 'Exam office', 'unit_id' => 20],
            ['id' => 4, 'name' => 'BGH manager', 'unit_id' => 30],
            ['id' => 5, 'name' => 'BGH admin', 'unit_id' => 30],
            ['id' => 6, 'name' => 'Other faculty', 'unit_id' => 11],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'faculty-manager', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'exam-manager', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'system-manager', 'guard_name' => 'web'],
            ['id' => 4, 'name' => 'super-admin', 'guard_name' => 'web'],
        ]);
        foreach ([2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 1] as $userId => $roleId) {
            DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => User::class, 'model_id' => $userId]);
        }
        DB::table('essay_exams')->insert(['id' => 10, 'code' => 'TL0010', 'title' => 'Import', 'created_by_user_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $exam = EssayExam::findOrFail(10);
        $notify = new ReflectionMethod(EssayExamController::class, 'notifyApprovalStage');
        $controller = new EssayExamController;

        foreach ([
            ['PENDING_DEPT', 1, [2]],
            ['PENDING_EXAM_OFFICE', 2, [3]],
            ['PENDING_BGH', 4, [4, 5]],
            ['APPROVED', 4, [1]],
            ['RETURNED', 4, [1]],
        ] as [$status, $actorId, $expected]) {
            $before = DB::table('system_notifications')->max('id') ?: 0;
            $notify->invoke($controller, $exam, $status, User::findOrFail($actorId));
            $actual = DB::table('system_notifications')->where('id', '>', $before)->pluck('user_id')->sort()->values()->all();
            $this->assertSame($expected, $actual, $status);
        }
    }
}
