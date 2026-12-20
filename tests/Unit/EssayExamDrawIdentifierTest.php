<?php

namespace Tests\Unit;

use Modules\EssayExam\Models\EssayExam;
use Modules\EssayExam\Models\EssayExamDraw;
use Tests\TestCase;

class EssayExamDrawIdentifierTest extends TestCase
{
    public function test_the_person_who_drew_the_paper_sees_the_real_code(): void
    {
        $draw = $this->draw(41, 7, 'APPROVED');

        $this->assertSame('TL0018D01', $draw->paperIdentifierFor(7));
    }

    public function test_everyone_else_sees_the_masked_code_once_the_exam_is_approved(): void
    {
        $draw = $this->draw(41, 7, 'APPROVED');
        $masked = $draw->exam->listedPaperIdentifier(1);

        $this->assertStringEndsWith('....', $masked);
        $this->assertSame($masked, $draw->paperIdentifierFor(8));
        $this->assertSame($masked, $draw->paperIdentifierFor(null));
    }

    public function test_before_approval_everyone_sees_the_real_code(): void
    {
        $draw = $this->draw(30, 7, 'DRAFT');

        $this->assertSame('TL0007D01', $draw->paperIdentifierFor(8));
        $this->assertSame('TL0007D01', $draw->paperIdentifierFor(7));
    }

    private function draw(int $examId, int $drawerId, string $status): EssayExamDraw
    {
        config(['app.key' => 'test-key']);

        $exam = new EssayExam(['code' => $examId === 41 ? 'TL0018' : 'TL0007', 'status' => $status]);
        $exam->id = $examId;

        $draw = new EssayExamDraw(['essay_exam_id' => $examId, 'paper_number' => 1, 'drawn_by_user_id' => $drawerId]);
        $draw->setRelation('exam', $exam);

        return $draw;
    }
}
