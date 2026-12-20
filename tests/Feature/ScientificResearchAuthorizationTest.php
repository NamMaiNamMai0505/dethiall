<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\ScientificResearch\Models\ScientificResearchCouncil;
use Modules\ScientificResearch\Models\ScientificResearchFile;
use Modules\ScientificResearch\Models\ScientificResearchProduct;
use Modules\ScientificResearch\Models\ScientificResearchRegistration;
use Modules\ScientificResearch\Models\ScientificResearchRegistrationExtension;
use Modules\ScientificResearch\Models\ScientificResearchRepositoryDocument;
use Modules\ScientificResearch\Models\ScientificResearchResult;
use Modules\Unit\Models\Unit;
use Tests\TestCase;

class ScientificResearchAuthorizationTest extends TestCase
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

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('scientific_research_registrations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->string('status');
            $table->string('review_note')->nullable();
            $table->string('unit_review_note')->nullable();
            $table->unsignedBigInteger('unit_reviewed_by')->nullable();
            $table->timestamp('unit_reviewed_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedInteger('progress_percent')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('scientific_research_registration_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('sort_order')->default(0);
        });
        Schema::create('scientific_research_results', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->string('status');
            $table->integer('implementation_year');
            $table->date('completed_on')->nullable();
            $table->text('summary')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('council_id')->nullable();
            $table->text('council_conclusion')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('scientific_research_files', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_type');
            $table->unsignedBigInteger('owner_id');
            $table->string('file_path');
            $table->string('file_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
        Schema::create('scientific_research_registration_extensions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('scientific_research_products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->string('type');
            $table->string('title');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('scientific_research_repository_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id')->nullable();
            $table->string('title')->nullable();
            $table->string('document_type')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('keywords')->nullable();
            $table->text('summary')->nullable();
            $table->string('authors')->nullable();
            $table->string('publisher')->nullable();
            $table->unsignedInteger('implementation_year')->nullable();
            $table->boolean('historical_import')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('scientific_research_councils', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->string('name');
            $table->string('type');
            $table->string('status')->default('PLANNED');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('system_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('module');
            $table->string('action');
            $table->string('type')->nullable();
            $table->string('title');
            $table->text('message');
            $table->string('url')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('scientific_research_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('title')->nullable();
            $table->json('changes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    private function actor(int $id, int $unitId, array $permissions): ResearchPermissionUser
    {
        DB::table('users')->insert(['id' => $id, 'name' => 'User '.$id, 'unit_id' => $unitId]);
        $user = new ResearchPermissionUser($permissions);
        $user->forceFill(['id' => $id, 'name' => 'User '.$id, 'unit_id' => $unitId]);
        $user->exists = true;
        $user->setRelation('unit', new Unit(['code' => 'TEST-'.$unitId]));

        return $user;
    }

    private function registration(int $ownerId, string $status = 'SUBMITTED'): ScientificResearchRegistration
    {
        return ScientificResearchRegistration::create(['user_id' => $ownerId, 'title' => 'Test research', 'status' => $status]);
    }

    public function test_file_download_requires_access_to_its_registration(): void
    {
        $owner = $this->actor(1, 10, []);
        $outsider = $this->actor(2, 20, ['scientific-research.registrations.index']);
        $registration = $this->registration($owner->id);
        $file = ScientificResearchFile::create([
            'owner_type' => 'registration', 'owner_id' => $registration->id,
            'file_path' => 'scientific-research/registration/test.pdf', 'file_name' => 'test.pdf',
        ]);

        $this->actingAs($outsider)->get(route('scientific-research.files.download', $file))->assertForbidden();

        Storage::fake('local');
        Storage::disk('local')->put($file->file_path, 'private content');
        $owner->allow('scientific-research.registrations.index');
        $this->actingAs($owner)->get(route('scientific-research.files.download', $file))->assertOk();
    }

    public function test_editor_cannot_accept_own_result(): void
    {
        $owner = $this->actor(1, 10, ['scientific-research.results.edit']);
        $registration = $this->registration($owner->id);
        $result = ScientificResearchResult::create([
            'registration_id' => $registration->id, 'status' => 'SUBMITTED',
            'implementation_year' => 2026, 'summary' => 'Original',
        ]);

        $this->actingAs($owner)->patch(route('scientific-research.results.update', $result), [
            'status' => 'ACCEPTED', 'implementation_year' => 2026, 'summary' => 'Original',
        ])->assertForbidden();
        $this->assertSame('SUBMITTED', $result->fresh()->status);
    }

    public function test_multiple_result_files_follow_unit_and_agency_approval_into_repository(): void
    {
        Storage::fake('local');
        $owner = $this->actor(1, 10, ['scientific-research.results.submit', 'scientific-research.results.edit']);
        $unit = $this->actor(2, 10, ['scientific-research.registrations.unit-approve']);
        $agency = $this->actor(3, 20, ['scientific-research.results.approve']);
        $registration = $this->registration($owner->id, 'IN_PROGRESS');

        $this->actingAs($owner)->post(route('scientific-research.results.store', $registration), [
            'implementation_year' => 2026,
            'summary' => 'Two submitted documents',
            'files' => [UploadedFile::fake()->create('report.pdf', 2, 'application/pdf'), UploadedFile::fake()->create('appendix.pdf', 2, 'application/pdf')],
        ])->assertRedirect();
        $result = ScientificResearchResult::firstOrFail();
        $this->assertSame(2, $result->files()->count());
        $this->actingAs($owner)->post(route('scientific-research.results.store', $registration), [
            'implementation_year' => 2026, 'files' => [UploadedFile::fake()->create('duplicate.pdf', 1, 'application/pdf')],
        ])->assertStatus(422);

        $this->actingAs($unit)->patch(route('scientific-research.results.review', $result), ['decision' => 'forward'])->assertRedirect();
        $this->assertSame(ScientificResearchResult::STATUS_UNIT_FORWARDED, $result->fresh()->status);
        $this->assertDatabaseHas('system_notifications', ['user_id' => $owner->id, 'title' => 'Đơn vị đã gửi kết quả tới KHQS']);

        $this->actingAs($agency)->patch(route('scientific-research.results.review', $result), ['decision' => 'receive'])->assertRedirect();
        $this->assertSame(ScientificResearchResult::STATUS_PENDING_APPROVAL, $result->fresh()->status);
        $this->actingAs($agency)->patch(route('scientific-research.results.review', $result), ['decision' => 'approve'])
            ->assertSessionHasErrors('council_id');
        $this->assertSame(ScientificResearchResult::STATUS_PENDING_APPROVAL, $result->fresh()->status);

        $council = ScientificResearchCouncil::create(['registration_id' => $registration->id, 'name' => 'Hội đồng nghiệm thu 2026', 'type' => 'ACCEPTANCE']);
        $this->actingAs($agency)->patch(route('scientific-research.results.review', $result), [
            'decision' => 'approve', 'council_id' => $council->id, 'council_conclusion' => 'Đạt yêu cầu',
        ])->assertRedirect();
        $this->assertSame(ScientificResearchResult::STATUS_ACCEPTED, $result->fresh()->status);
        $this->assertSame('COMPLETED', $registration->fresh()->status);
        $this->assertSame(2, ScientificResearchRepositoryDocument::count());
        $this->assertDatabaseHas('system_notifications', ['user_id' => $owner->id, 'title' => 'Đề tài đã hoàn thành']);
    }

    public function test_agency_can_import_historical_document_without_registration_and_reader_can_download_it(): void
    {
        Storage::fake('local');
        $agency = $this->actor(1, 10, ['scientific-research.repository.create', 'scientific-research.results.approve']);
        $reader = $this->actor(2, 20, ['scientific-research.repository.index']);

        $this->actingAs($agency)->post(route('scientific-research.repository.store'), [
            'historical_import' => '1',
            'title' => 'Đề tài năm 2020',
            'document_type' => 'RESEARCH_TOPIC',
            'implementation_year' => 2020,
            'authors' => 'Nguyễn Văn A',
            'file' => UploadedFile::fake()->create('de-tai.pdf', 2, 'application/pdf'),
        ])->assertRedirect();
        $document = ScientificResearchRepositoryDocument::firstOrFail();
        $this->assertNull($document->registration_id);
        $this->assertTrue($document->historical_import);
        $this->assertSame(2020, (int) $document->implementation_year);
        $this->actingAs($reader)->get(route('scientific-research.repository.download', $document))->assertOk();
    }

    public function test_revision_requires_new_submission_and_restarts_at_unit(): void
    {
        Storage::fake('local');
        $owner = $this->actor(1, 10, ['scientific-research.results.submit']);
        $unit = $this->actor(2, 10, ['scientific-research.registrations.unit-approve']);
        $outsider = $this->actor(3, 20, ['scientific-research.registrations.unit-approve']);
        $registration = $this->registration($owner->id, 'IN_PROGRESS');
        $this->actingAs($owner)->post(route('scientific-research.results.store', $registration), [
            'implementation_year' => 2026,
            'files' => [UploadedFile::fake()->create('first.pdf', 1, 'application/pdf')],
        ])->assertRedirect();
        $first = ScientificResearchResult::firstOrFail();

        $this->actingAs($outsider)->patch(route('scientific-research.results.review', $first), ['decision' => 'forward'])->assertForbidden();
        $this->actingAs($unit)->patch(route('scientific-research.results.review', $first), [
            'decision' => 'revise', 'review_note' => 'Bổ sung biên bản nghiệm thu',
        ])->assertRedirect();
        $this->assertSame(ScientificResearchResult::STATUS_NEEDS_REVISION, $first->fresh()->status);
        $this->assertDatabaseHas('system_notifications', ['user_id' => $owner->id, 'title' => 'Kết quả NCKH cần bổ sung']);

        $this->actingAs($owner)->post(route('scientific-research.results.store', $registration), [
            'implementation_year' => 2026,
            'files' => [UploadedFile::fake()->create('completed.pdf', 1, 'application/pdf')],
        ])->assertRedirect();
        $this->assertSame(2, ScientificResearchResult::count());
        $this->assertSame(ScientificResearchResult::STATUS_SUBMITTED, ScientificResearchResult::latest('id')->first()->status);
    }

    public function test_registration_status_cannot_complete_result_without_council_review(): void
    {
        $owner = $this->actor(1, 10, []);
        $manager = $this->actor(2, 20, ['scientific-research.registrations.status']);
        $registration = $this->registration($owner->id, 'ACCEPTANCE_PENDING');
        ScientificResearchResult::create(['registration_id' => $registration->id, 'status' => 'SUBMITTED', 'implementation_year' => 2026]);

        $this->actingAs($manager)->patch(route('scientific-research.registrations.status', $registration), [
            'status' => 'COMPLETED',
        ])->assertStatus(422);
        $this->assertSame('ACCEPTANCE_PENDING', $registration->fresh()->status);
    }

    public function test_unit_approver_cannot_approve_another_units_registration(): void
    {
        $reviewer = $this->actor(1, 10, ['scientific-research.registrations.unit-approve']);
        $otherOwner = $this->actor(2, 20, []);
        $otherRegistration = $this->registration($otherOwner->id);

        $this->actingAs($reviewer)->patch(route('scientific-research.registrations.status', $otherRegistration), [
            'status' => 'UNIT_APPROVED',
        ])->assertForbidden();
        $this->assertSame('SUBMITTED', $otherRegistration->fresh()->status);
    }

    public function test_unit_approver_can_approve_a_registration_in_their_unit(): void
    {
        $reviewer = $this->actor(1, 10, ['scientific-research.registrations.unit-approve']);
        $owner = $this->actor(2, 10, []);
        $registration = $this->registration($owner->id);

        $this->actingAs($reviewer)->patch(route('scientific-research.registrations.status', $registration), [
            'status' => 'UNIT_APPROVED',
        ])->assertRedirect();
        $this->assertSame('UNIT_APPROVED', $registration->fresh()->status);
    }

    public function test_owner_cannot_change_an_approved_extension(): void
    {
        $owner = $this->actor(1, 10, ['scientific-research.registrations.submit']);
        $registration = $this->registration($owner->id);
        $extension = ScientificResearchRegistrationExtension::create([
            'registration_id' => $registration->id, 'status' => 'APPROVED',
        ]);

        $this->actingAs($owner)->patch(route('scientific-research.registrations.extension.update', $extension), [
            'requested_until' => '2027-12-31', 'request_note' => 'Change approved date',
        ])->assertForbidden();
        $this->actingAs($owner)->delete(route('scientific-research.registrations.extension.destroy', $extension))->assertForbidden();
    }

    public function test_product_editor_cannot_move_a_product_to_another_users_registration(): void
    {
        $owner = $this->actor(1, 10, ['scientific-research.products.edit']);
        $otherOwner = $this->actor(2, 20, []);
        $ownRegistration = $this->registration($owner->id);
        $otherRegistration = $this->registration($otherOwner->id);
        $product = ScientificResearchProduct::create([
            'registration_id' => $ownRegistration->id, 'type' => 'ARTICLE',
            'title' => 'Article', 'status' => 'RECORDED',
        ]);

        $this->actingAs($owner)->patch(route('scientific-research.products.update', $product), [
            'registration_id' => $otherRegistration->id, 'type' => 'ARTICLE',
            'title' => 'Article', 'status' => 'RECORDED',
        ])->assertForbidden();
        $this->assertSame($ownRegistration->id, $product->fresh()->registration_id);
    }

    public function test_product_creator_cannot_mark_their_own_product_accepted(): void
    {
        $owner = $this->actor(1, 10, ['scientific-research.products.create']);
        $registration = $this->registration($owner->id);

        $this->actingAs($owner)->post(route('scientific-research.products.store'), [
            'registration_id' => $registration->id, 'type' => 'ARTICLE',
            'title' => 'Article', 'status' => 'ACCEPTED',
        ])->assertForbidden();
        $this->assertSame(0, ScientificResearchProduct::count());
    }

    public function test_repository_download_requires_access_to_its_registration(): void
    {
        $owner = $this->actor(1, 10, ['scientific-research.repository.index']);
        $outsider = $this->actor(2, 20, ['scientific-research.repository.index']);
        $registration = $this->registration($owner->id);
        $documentId = DB::table('scientific_research_repository_documents')->insertGetId([
            'registration_id' => $registration->id,
            'file_path' => 'scientific-research/repository/private.pdf',
        ]);
        $document = ScientificResearchRepositoryDocument::findOrFail($documentId);

        $this->actingAs($outsider)->get(route('scientific-research.repository.download', $document))->assertForbidden();

        Storage::fake('local');
        Storage::disk('local')->put($document->file_path, 'private document');
        $this->actingAs($owner)->get(route('scientific-research.repository.download', $document))->assertOk();
    }

    public function test_legacy_public_file_is_moved_to_private_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $path = 'scientific-research/registration/legacy.pdf';
        DB::table('scientific_research_files')->insert([
            'owner_type' => 'registration', 'owner_id' => 1,
            'file_path' => $path, 'file_name' => 'legacy.pdf',
        ]);
        Storage::disk('public')->put($path, 'legacy content');
        Storage::disk('public')->put('scientific-research/result/orphan.pdf', 'orphan content');

        $migration = require base_path('modules/ScientificResearch/Database/Migrations/2026_09_23_000001_secure_scientific_research_files.php');
        $migration->up();

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertExists('scientific-research/result/orphan.pdf');
        Storage::disk('public')->assertMissing('scientific-research/result/orphan.pdf');
    }
}

class ResearchPermissionUser extends User
{
    public function __construct(private array $allowedPermissions = [])
    {
        parent::__construct();
    }

    public function allow(string $permission): void
    {
        $this->allowedPermissions[] = $permission;
    }

    public function hasRole($roles, ?string $guard = null): bool
    {
        return false;
    }

    public function can($abilities, $arguments = [])
    {
        return in_array($abilities, $this->allowedPermissions, true);
    }
}
