<?php

namespace Tests\Unit;

use Modules\EssayExam\Models\EssayExam;
use Tests\TestCase;

class EssayExamListedIdentifierTest extends TestCase
{
    public function test_only_completed_exams_use_masked_identifiers_and_metadata_qr(): void
    {
        config(['app.key' => 'test-key']);
        $exam = new EssayExam(['code' => 'TL0001', 'status' => 'PENDING_BGH', 'academic_year' => '2026-2027', 'semester' => '1', 'exam_type' => 'essay']);
        $exam->id = 12;
        $exam->setRelation('subject', null);
        $this->assertSame('TL0001D01', $exam->listedPaperIdentifier(1));
        $this->assertSame('1', $exam->listedPaperIdentifier(1, true));
        $exam->status = 'APPROVED';
        $expected = hash_hmac('sha256', 'paper-code|12|TL0001D01', 'test-key');
        $this->assertSame(substr($expected, 0, 9).'....', $exam->listedPaperIdentifier(1));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{9}\.{4}$/', $exam->listedPaperIdentifier(1, true));
        $this->assertNotSame($exam->listedPaperIdentifier(1), $exam->listedPaperIdentifier(2));
        $this->assertSame('TL0001D01', $exam->paperCode(1));
        $payload = json_decode($exam->paperQrPayload(1), true);
        $this->assertSame(['ma_de', 'mon', 'nam_hoc', 'hoc_ky', 'dang_de'], array_keys($payload));
        $this->assertSame($expected, $payload['ma_de']);
    }
}
