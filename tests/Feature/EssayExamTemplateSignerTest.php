<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\EssayExam\Controllers\EssayExamController;
use Modules\EssayExam\Models\EssayExam;
use Modules\EssayExam\Services\EssayExamTemplateSigner;
use Modules\ExportTemplates\Contracts\DocumentConverterInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class EssayExamTemplateSignerTest extends TestCase
{
    public function test_date_fields_with_word_tabs_are_normalized(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'exam');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Ngày</w:t><w:tab/><w:t>tháng</w:t><w:tab/><w:t>năm</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        try {
            (new \ReflectionMethod(EssayExamTemplateSigner::class, 'normalizeDateFields'))->invoke(app(EssayExamTemplateSigner::class), $path);
            $zip->open($path);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertStringContainsString('${approval_date}', $xml);
        } finally {
            unlink($path);
        }
    }

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    public function test_new_word_template_uses_actual_teacher_faculty_and_approver_signatures(): void
    {
        Storage::fake('local');
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->softDeletes();
        });
        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->softDeletes();
        });
        Schema::create('classes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->softDeletes();
        });
        Schema::create('essay_exams', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->string('title');
            $t->string('status')->default('DRAFT');
            $t->unsignedBigInteger('subject_id');
            $t->unsignedBigInteger('class_id');
            $t->unsignedBigInteger('created_by_user_id');
            $t->string('source_document_path')->nullable();
            $t->string('source_pdf_path')->nullable();
            $t->timestamps();
        });
        Schema::create('essay_exam_workflow_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('essay_exam_id');
            $t->string('action');
            $t->string('to_status')->nullable();
            $t->unsignedBigInteger('actor_user_id')->nullable();
            $t->timestamps();
        });
        Schema::create('digital_signatures', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('display_name');
            $t->string('role_line2')->nullable();
            $t->string('image_path');
            $t->boolean('is_active');
            $t->boolean('is_default');
            $t->integer('sort_order');
            $t->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Teacher Actual'], ['id' => 2, 'name' => 'Faculty Actual'], ['id' => 3, 'name' => 'BGH Actual'],
        ]);
        DB::table('subjects')->insert(['id' => 1, 'name' => 'Subject Actual']);
        DB::table('classes')->insert(['id' => 1, 'name' => 'Class Actual']);
        $source = 'essay-exam/imports/sample.docx';
        Storage::disk('local')->put($source, file_get_contents(public_path('samples/essay-exam/Mau_import_chuan.docx')));
        DB::table('essay_exams')->insert(['id' => 5, 'code' => 'TL0005', 'title' => 'Sample', 'subject_id' => 1, 'class_id' => 1, 'created_by_user_id' => 1, 'source_document_path' => $source, 'created_at' => now(), 'updated_at' => now()]);
        $image = Storage::disk('local')->path('signature.png');
        $png = imagecreatetruecolor(200, 60);
        imagepng($png, $image);
        imagedestroy($png);
        DB::table('digital_signatures')->insert([
            ['user_id' => 1, 'display_name' => 'Teacher Signed', 'role_line2' => 'Thiếu tá', 'image_path' => $image, 'is_active' => 1, 'is_default' => 1, 'sort_order' => 0],
            ['user_id' => 2, 'display_name' => 'Faculty Signed', 'role_line2' => 'Thượng tá', 'image_path' => $image, 'is_active' => 1, 'is_default' => 1, 'sort_order' => 0],
        ]);
        $this->app->instance(DocumentConverterInterface::class, new class implements DocumentConverterInterface
        {
            public function supports(string $sourceExtension, string $targetExtension): bool
            {
                return true;
            }

            public function convert(string $sourcePath, string $targetExtension, ?string $destinationPath = null): string
            {
                file_put_contents($destinationPath, '%PDF-1.4 test');

                return $destinationPath;
            }
        });

        $signer = app(EssayExamTemplateSigner::class);
        $exam = EssayExam::findOrFail(5);
        $this->assertTrue($signer->supports($exam));
        $signer->syncImportedDocument($exam);
        $this->assertTrue($signer->supports($exam->fresh()));
        $teacherStage = $this->wordXml($exam->fresh()->source_document_path);
        $this->assertStringContainsString('Thiếu tá Teacher Signed', $teacherStage);
        $this->assertStringNotContainsString('Faculty Signed', $teacherStage);
        $this->assertSame(1, substr_count($teacherStage, '<v:shape'));
        DB::table('essay_exam_workflow_logs')->insert(['essay_exam_id' => 5, 'action' => 'APPROVE', 'to_status' => 'PENDING_EXAM_OFFICE', 'actor_user_id' => 2, 'created_at' => now(), 'updated_at' => now()]);
        $signer->syncImportedDocument($exam->fresh());
        $facultyStage = $this->wordXml($exam->fresh()->source_document_path);
        $this->assertStringContainsString('Thượng tá Faculty Signed', $facultyStage);
        $this->assertSame(2, substr_count($facultyStage, '<v:shape'));
        DB::table('essay_exam_workflow_logs')->insert(['essay_exam_id' => 5, 'action' => 'SUBMIT', 'to_status' => 'PENDING_DEPT', 'actor_user_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $signer->syncImportedDocument($exam->fresh());
        $this->assertStringNotContainsString('Faculty Signed', $this->wordXml($exam->fresh()->source_document_path));
        DB::table('essay_exam_workflow_logs')->insert(['essay_exam_id' => 5, 'action' => 'APPROVE', 'to_status' => 'PENDING_EXAM_OFFICE', 'actor_user_id' => 2, 'created_at' => now(), 'updated_at' => now()]);
        $signer->syncImportedDocument($exam->fresh());
        $pdfPath = $signer->renderPdf($exam, User::findOrFail(3), ['path' => $image, 'display_name' => 'BGH Signed', 'role_line2' => 'Đại tá']);
        Storage::disk('local')->assertExists($pdfPath);
        $wordPath = substr($pdfPath, 0, -4).'.docx';
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($wordPath)));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        foreach (['Đại tá BGH Signed', 'Thượng tá Faculty Signed', 'Thiếu tá Teacher Signed', 'Subject Actual', 'Class Actual', 'Ngày '.now('Asia/Ho_Chi_Minh')->day.' tháng '.now('Asia/Ho_Chi_Minh')->month] as $name) {
            $this->assertStringContainsString($name, $xml);
        }
        $this->assertSame(3, substr_count($xml, '<v:shape'));
        $this->assertStringNotContainsString('${', $xml);
        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($xml));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $approvalCell = $xpath->query('(/w:document/w:body/w:tbl)[1]/w:tr[2]/w:tc[1]')->item(0);
        $teacherCell = $xpath->query('(/w:document/w:body/w:tbl)[3]/w:tr[1]/w:tc[1]')->item(0);
        $facultyCell = $xpath->query('(/w:document/w:body/w:tbl)[3]/w:tr[1]/w:tc[2]')->item(0);
        foreach ([[$approvalCell, 'Đại tá BGH Signed'], [$teacherCell, 'Thiếu tá Teacher Signed'], [$facultyCell, 'Thượng tá Faculty Signed']] as [$cell, $name]) {
            $this->assertStringContainsString($name, $cell->textContent);
            $this->assertSame(1, $xpath->query('.//w:pict', $cell)->length);
        }
        foreach ([[$approvalCell, 6], [$teacherCell, 3], [$facultyCell, 3]] as [$cell, $paragraph]) {
            $this->assertSame(1, $xpath->query('./w:p['.$paragraph.']//w:pict', $cell)->length);
            $this->assertSame('center', $xpath->query('./w:p['.$paragraph.']/w:pPr/w:jc', $cell)->item(0)?->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val'));
        }
        $previewPath = $signer->renderPdf($exam);
        $this->assertNotSame($pdfPath, $previewPath);
        Storage::disk('local')->assertExists($previewPath);
        $this->assertTrue($zip->open(Storage::disk('local')->path(substr($previewPath, 0, -4).'.docx')));
        $previewXml = $zip->getFromName('word/document.xml');
        $zip->close();
        $this->assertStringNotContainsString('BGH Signed', $previewXml);
        $this->assertStringContainsString('Ngày ..... tháng ..... năm .....', $previewXml);
        $this->assertStringContainsString('Faculty Signed', $previewXml);
        $this->assertStringContainsString('Teacher Signed', $previewXml);
        $this->assertSame(2, substr_count($previewXml, '<v:shape'));
        $this->assertStringNotContainsString('${', $previewXml);
        $signer->syncImportedDocument($exam->fresh(), User::findOrFail(3), ['path' => $image, 'display_name' => 'BGH Signed', 'role_line2' => 'Đại tá']);
        $this->assertStringContainsString('Đại tá BGH Signed', $this->wordXml($exam->fresh()->source_document_path));
        $this->assertSame(3, substr_count($this->wordXml($exam->fresh()->source_document_path), '<v:shape'));

        DB::table('digital_signatures')->insert(['user_id' => 3, 'display_name' => 'BGH Signed', 'role_line2' => 'Đại tá', 'image_path' => $image, 'is_active' => 1, 'is_default' => 1, 'sort_order' => 0]);
        $exam->update(['status' => 'PENDING_BGH']);
        $currentPdf = $exam->fresh()->source_pdf_path;
        $bgh = new EssayExamBghTestUser;
        $bgh->id = 3;
        $bgh->name = 'BGH Actual';
        $request = Request::create('/essay-exams/approval/print/5', 'POST', ['print_mode' => 'digital']);
        $request->setUserResolver(fn () => $bgh);
        $response = (new EssayExamController)->savePrintedApprovalDocument($request, $exam->fresh());
        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame('PENDING_BGH', $exam->fresh()->status);
        $this->assertSame($currentPdf, $exam->fresh()->source_pdf_path);
    }

    private function wordXml(string $path): string
    {
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($path)));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return $xml;
    }
}

class EssayExamBghTestUser extends User
{
    public function hasAnyRole(...$roles): bool
    {
        return in_array('bgh', (array) ($roles[0] ?? []), true);
    }
}
