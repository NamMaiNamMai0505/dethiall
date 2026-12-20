<?php

namespace Tests\Unit;

use Modules\EssayExam\Controllers\EssayExamController;
use Modules\Lms\Models\LmsQuestion;
use PHPUnit\Framework\TestCase;

class LmsQuestionTypesTest extends TestCase
{
    public function test_import_parser_recognizes_all_new_question_types(): void
    {
        $text = <<<'TXT'
Câu 1. [NHIỀU ĐÁP ÁN] Chọn các số nguyên tố.
A. 2
B. 4
C. 5
D. 9
ANSWER: A, C

Câu 2. [CHỌN CHỖ TRỐNG] [1] là thủ đô, [2] là cố đô.
A. Hà Nội
B. Huế
ANSWER: 1=A, 2=B

Câu 3. [ĐIỀN CHỖ TRỐNG] Thủ đô Việt Nam là [1].
ANSWER: Hà Nội

Câu 4. [ĐÚNG SAI] Trái Đất quay quanh Mặt Trời.
ANSWER: Đúng

Câu 5. [KÉO THẢ] Kéo đáp án: [1] là thủ đô, [2] là cố đô.
A. Hà Nội
B. Huế
ANSWER: 1=A, 2=B
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertSame(['mcq_multi', 'fill_select', 'fill_blank', 'true_false', 'drag_drop'], array_column($rows, 'question_type'));
    }

    public function test_imported_answers_are_stored_in_the_existing_columns(): void
    {
        $multi = LmsQuestion::payloadFromImportedRow([
            'question_type' => 'mcq_multi', 'content' => 'Chọn số nguyên tố',
            'options' => ['2', '4', '5'], 'answer' => 'A, C',
        ]);
        $fill = LmsQuestion::payloadFromImportedRow([
            'question_type' => 'fill_select', 'content' => '[1] là thủ đô, [2] là cố đô',
            'options' => ['Hà Nội', 'Huế'], 'answer' => '1=A, 2=B',
        ]);
        $truth = LmsQuestion::payloadFromImportedRow([
            'question_type' => 'true_false', 'content' => 'Trái Đất quay quanh Mặt Trời', 'answer' => 'Đúng',
        ]);

        $this->assertSame(['type' => 'mcq_multi', 'correct_answer' => '0,2'], array_intersect_key($multi, ['type' => 1, 'correct_answer' => 1]));
        $this->assertSame('1=0,2=1', $fill['correct_answer']);
        $this->assertSame('true', $truth['correct_answer']);
    }

    public function test_import_parser_infers_types_without_markers(): void
    {
        $text = <<<'TXT'
Câu 1. Chọn các số nguyên tố.
A. 2
B. 4
C. 5
D. 9
ANSWER: A, C

Câu 2. Điền chỗ trống: [1] là thủ đô.
ANSWER: Hà Nội

Câu 3. Trái Đất quay quanh Mặt Trời.
ANSWER: Đúng
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertSame(['mcq_multi', 'fill_blank', 'true_false'], array_column($rows, 'question_type'));
        $this->assertSame('A, C', $rows[0]['answer']);
    }

    public function test_scoring_supports_multi_blank_and_truth_questions(): void
    {
        $multi = new LmsQuestion(['type' => 'mcq_multi', 'options' => ['2', '4', '5'], 'correct_answer' => '0,2']);
        $fill = new LmsQuestion(['type' => 'drag_drop', 'options' => ['Hà Nội', 'Huế'], 'correct_answer' => '1=0,2=1']);
        $blank = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => 'Hà Nội']);
        $multiBlank = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => '1=Hà Nội,2=Huế']);
        $truth = new LmsQuestion(['type' => 'true_false', 'correct_answer' => 'true']);

        $this->assertTrue($multi->isCorrect(['2', '0']));
        $this->assertFalse($multi->isCorrect(['0']));
        $this->assertTrue($fill->isCorrect([1 => '0', 2 => '1']));
        $this->assertFalse($fill->isCorrect([1 => '0', 2 => '0']));
        $this->assertTrue($blank->isCorrect(['1' => '  hà   nội ']));
        $this->assertTrue($multiBlank->isCorrect(['1' => ' Hà Nội ', '2' => 'Huế']));
        $this->assertFalse($multiBlank->isCorrect(['1' => 'Hà Nội', '2' => 'Đà Nẵng']));
        $this->assertTrue($truth->isCorrect('Đúng'));
        $this->assertFalse($truth->isCorrect('Sai'));
    }

    public function test_point_marker_pasted_into_answer_is_ignored(): void
    {
        // Đáp án import từ Word thường bị dính thang điểm "[1,0 điểm]"; nếu giữ
        // nguyên thì học viên chọn đúng vẫn bị chấm sai.
        $mcq = new LmsQuestion(['type' => 'mcq', 'options' => ['Một', 'Hai', 'Ba'], 'correct_answer' => 'C [1,0 điểm]']);

        $this->assertTrue($mcq->isCorrect('2'));
        $this->assertTrue($mcq->isCorrect('C'));
        $this->assertSame('C', $mcq->correctAnswerLabel());
        $this->assertSame('C', $mcq->correctAnswerInput());

        $blank = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => 'Hà Nội [1,0 điểm]']);

        $this->assertTrue($blank->isCorrect([1 => 'Hà Nội']));
        $this->assertSame('Hà Nội', $blank->correctAnswerLabel());
        $this->assertSame('Hà Nội', $blank->correctAnswerInput());
    }

    public function test_import_strips_point_marker_from_text_answers(): void
    {
        $payload = LmsQuestion::payloadFromImportedRow([
            'question_type' => 'fill_blank',
            'content' => 'Thủ đô Việt Nam là [1].',
            'answer' => 'Hà Nội [1,0 điểm]',
        ]);

        $this->assertSame('Hà Nội', $payload['correct_answer']);
    }

    public function test_fill_blank_accepts_any_accepted_variant(): void
    {
        $blank = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => 'Vmax / V max / Vận tốc tối đa']);

        $this->assertTrue($blank->isCorrect([1 => 'Vmax']));
        $this->assertTrue($blank->isCorrect([1 => 'V max']));
        $this->assertTrue($blank->isCorrect([1 => 'vận tốc tối đa']));
        $this->assertTrue($blank->isCorrect([1 => 'VMAX']));
        $this->assertFalse($blank->isCorrect([1 => 'Vm']));
        $this->assertFalse($blank->isCorrect([1 => '']));

        $short = new LmsQuestion(['type' => 'short', 'correct_answer' => 'Vmax; Vận tốc tối đa']);

        $this->assertTrue($short->isCorrect('V max'));
        $this->assertTrue($short->isCorrect('vận tốc tối đa'));
        $this->assertFalse($short->isCorrect('Vmin'));

        // "/" không có khoảng trắng vẫn là một đáp án duy nhất (km/h).
        $unit = new LmsQuestion(['type' => 'short', 'correct_answer' => 'km/h']);

        $this->assertTrue($unit->isCorrect('km/h'));
        $this->assertFalse($unit->isCorrect('km'));
    }

    public function test_single_blank_label_does_not_show_blank_prefix(): void
    {
        $single = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => 'Hà Nội']);
        $multi = new LmsQuestion(['type' => 'fill_blank', 'correct_answer' => '1=Hà Nội,2=Huế']);

        $this->assertSame('Hà Nội', $single->givenAnswerLabel([1 => 'Hà Nội']));
        $this->assertSame('[1] Hà Nội; [2] Huế', $multi->givenAnswerLabel([1 => 'Hà Nội', 2 => 'Huế']));
    }
}
