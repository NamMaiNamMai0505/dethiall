<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ExamOrganization\Controllers\ExamOrganizationController;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ExamOrganizationGradingHoursTest extends TestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('exam_organization_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->timestamps();
        });
        Schema::create('conversion_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('unit');
            $table->string('conversion_method');
            $table->decimal('coefficient', 8, 2);
            $table->boolean('is_active');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('instructors', function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('exam_organization_actions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->string('action_type')->nullable();
            $table->string('name')->nullable();
            $table->unsignedBigInteger('instructor_id')->nullable();
            $table->string('role');
            $table->unsignedBigInteger('conversion_category_id')->nullable();
            $table->unsignedInteger('planned_papers')->nullable();
            $table->unsignedInteger('graded_papers')->nullable();
            $table->decimal('converted_hours', 8, 2)->nullable();
            $table->string('status')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('exam_organization_candidates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->string('candidate_number')->nullable();
            $table->boolean('absent')->default(false);
            $table->string('packet_number')->nullable();
            $table->unsignedBigInteger('grader_action_id')->nullable();
            $table->timestamps();
        });
        Schema::create('exam_organization_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->string('process_type');
            $table->string('method')->nullable();
            $table->string('from_number')->nullable();
            $table->string('to_number')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('database_management_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('table_name');
            $table->string('record_key')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('request_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_grader_assignment_saves_planned_papers_without_finalizing_hours(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('instructors')->insert([['id' => 101], ['id' => 102]]);
        DB::table('conversion_categories')->insert([
            'id' => 1, 'name' => 'Chấm bài', 'unit' => 'Bài',
            'conversion_method' => 'coefficient', 'coefficient' => 0.2, 'is_active' => true,
        ]);

        $request = Request::create('/exam-organization/actions', 'POST', [
            'plan_id' => 1,
            'action_type' => 'ASSIGNMENT',
            'role' => 'GRADER',
            'grader_count' => 2,
            'graders' => [
                ['instructor_id' => 101, 'conversion_category_id' => 1, 'planned_papers' => 3],
                ['instructor_id' => 102, 'conversion_category_id' => 1, 'planned_papers' => 2],
            ],
        ]);
        $request->setUserResolver(fn () => new class
        {
            public int $id = 1;

            public function can(string $permission): bool
            {
                return true;
            }
        });

        app(ExamOrganizationController::class)->action($request);

        $this->assertDatabaseHas('exam_organization_actions', ['plan_id' => 1, 'instructor_id' => 101, 'planned_papers' => 3, 'graded_papers' => null, 'converted_hours' => null]);
        $this->assertDatabaseHas('exam_organization_actions', ['plan_id' => 1, 'instructor_id' => 102, 'planned_papers' => 2, 'graded_papers' => null, 'converted_hours' => null]);
    }

    public function test_hours_follow_papers_entered_for_each_grader_without_packet_assignment_and_reset_after_absence(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('conversion_categories')->insert([
            ['id' => 1, 'name' => 'Chấm bài A', 'unit' => 'Bài', 'conversion_method' => 'coefficient', 'coefficient' => 0.1, 'is_active' => true],
            ['id' => 2, 'name' => 'Chấm bài B', 'unit' => 'Bài', 'conversion_method' => 'coefficient', 'coefficient' => 0.2, 'is_active' => true],
        ]);
        DB::table('exam_organization_actions')->insert([
            ['id' => 11, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1],
            ['id' => 12, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 2],
        ]);
        for ($number = 1; $number <= 5; $number++) {
            DB::table('exam_organization_candidates')->insert([
                'plan_id' => 1,
                'candidate_number' => (string) $number,
                'absent' => $number === 5,
                'packet_number' => null,
            ]);
        }

        $this->process(['plan_id' => 1, 'process_type' => 'GRADING_HOURS', 'grader_assignments' => [
            11 => ['mode' => 'manual', 'papers' => 2],
            12 => ['mode' => 'manual', 'papers' => 2],
        ]]);

        $this->assertDatabaseHas('exam_organization_actions', ['id' => 11, 'graded_papers' => 2, 'converted_hours' => 0.2]);
        $this->assertDatabaseHas('exam_organization_actions', ['id' => 12, 'graded_papers' => 2, 'converted_hours' => 0.4]);
        $this->assertDatabaseHas('exam_organization_candidates', ['candidate_number' => '5', 'grader_action_id' => null]);

        $this->process(['plan_id' => 1, 'process_type' => 'ABSENT', 'from_number' => '2']);

        $this->assertDatabaseHas('exam_organization_actions', ['id' => 11, 'graded_papers' => null, 'converted_hours' => null]);
        $this->assertDatabaseHas('exam_organization_actions', ['id' => 12, 'graded_papers' => null, 'converted_hours' => null]);
        $this->assertDatabaseHas('exam_organization_candidates', ['candidate_number' => '2', 'absent' => true, 'packet_number' => null]);
    }

    public function test_selecting_a_class_counts_numbered_candidates_minus_absentees(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('conversion_categories')->insert([
            'id' => 1, 'name' => 'Chấm bài', 'unit' => 'Bài',
            'conversion_method' => 'coefficient', 'coefficient' => 0.1, 'is_active' => true,
        ]);
        DB::table('exam_organization_actions')->insert([
            ['id' => 11, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1],
            ['id' => 12, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1],
        ]);
        for ($number = 1; $number <= 5; $number++) {
            DB::table('exam_organization_candidates')->insert([
                'plan_id' => 1, 'candidate_number' => (string) $number,
                'absent' => $number === 5,
            ]);
        }

        $this->process(['plan_id' => 1, 'process_type' => 'GRADING_HOURS', 'grader_assignments' => [
            11 => ['mode' => 'class', 'class_id' => 10],
            12 => ['mode' => 'manual', 'papers' => 0],
        ]]);

        $this->assertDatabaseHas('exam_organization_actions', ['id' => 11, 'graded_papers' => 4, 'converted_hours' => 0.4]);
        $this->assertDatabaseHas('exam_organization_actions', ['id' => 12, 'graded_papers' => 0, 'converted_hours' => 0]);
    }

    public function test_all_absent_candidates_produce_zero_grading_hours_without_packets(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('conversion_categories')->insert([
            'id' => 1, 'name' => 'Chấm bài', 'unit' => 'Bài',
            'conversion_method' => 'coefficient', 'coefficient' => 0.1, 'is_active' => true,
        ]);
        DB::table('exam_organization_actions')->insert([
            'id' => 11, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1,
        ]);
        DB::table('exam_organization_candidates')->insert([
            'plan_id' => 1, 'candidate_number' => '1', 'absent' => true,
        ]);

        $this->process(['plan_id' => 1, 'process_type' => 'GRADING_HOURS', 'grader_assignments' => [
            11 => ['mode' => 'class', 'class_id' => 10],
        ]]);

        $this->assertDatabaseHas('exam_organization_actions', ['id' => 11, 'graded_papers' => 0, 'converted_hours' => 0]);
    }

    public function test_papers_cannot_be_assigned_to_more_than_one_grader(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('conversion_categories')->insert([
            'id' => 1, 'name' => 'Chấm bài', 'unit' => 'Bài',
            'conversion_method' => 'coefficient', 'coefficient' => 0.1, 'is_active' => true,
        ]);
        DB::table('exam_organization_actions')->insert([
            ['id' => 11, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1],
            ['id' => 12, 'plan_id' => 1, 'role' => 'GRADER', 'conversion_category_id' => 1],
        ]);
        DB::table('exam_organization_candidates')->insert([
            'plan_id' => 1, 'candidate_number' => '1', 'absent' => false,
        ]);

        try {
            $this->process(['plan_id' => 1, 'process_type' => 'GRADING_HOURS', 'grader_assignments' => [
                11 => ['mode' => 'class', 'class_id' => 10],
                12 => ['mode' => 'manual', 'papers' => 1],
            ]]);
            $this->fail('The same paper cannot be counted twice.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $this->assertDatabaseHas('exam_organization_actions', ['id' => 11, 'graded_papers' => null, 'converted_hours' => null]);
        $this->assertDatabaseHas('exam_organization_actions', ['id' => 12, 'graded_papers' => null, 'converted_hours' => null]);
    }

    public function test_deleting_a_processing_log_writes_an_audit_row_with_the_permission_used(): void
    {
        DB::table('exam_organization_plans')->insert(['id' => 1, 'class_id' => 10]);
        DB::table('exam_organization_logs')->insert([
            'id' => 5, 'plan_id' => 1, 'process_type' => 'PACKET',
            'from_number' => '1', 'to_number' => '20', 'created_by' => 1,
        ]);

        $request = Request::create('/exam-organization/logs/5', 'DELETE');
        $request->setUserResolver(fn () => new class
        {
            public int $id = 7;

            public function can(string $permission): bool
            {
                return true;
            }
        });
        app(ExamOrganizationController::class)->destroyLog($request, \Modules\ExamOrganization\Models\ExamOrganizationLog::findOrFail(5));

        $this->assertDatabaseMissing('exam_organization_logs', ['id' => 5]);
        $this->assertDatabaseHas('database_management_audits', [
            'actor_id' => 7,
            'action' => 'exam_organization.log_deleted',
            'table_name' => 'exam_organization_logs',
            'record_key' => '5',
        ]);
        $audit = DB::table('database_management_audits')->first();
        $this->assertSame('exam-organization.execution', json_decode($audit->after_values, true)['permission']);
        $this->assertSame('PACKET', json_decode($audit->before_values, true)['process_type']);
    }

    private function process(array $data): void
    {
        $request = Request::create('/exam-organization/process', 'POST', $data);
        $request->setUserResolver(fn () => new class
        {
            public int $id = 1;

            public function can(string $permission): bool
            {
                return true;
            }
        });
        app(ExamOrganizationController::class)->process($request);
    }
}
