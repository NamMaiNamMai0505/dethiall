<?php

namespace Tests\Unit;

use Modules\EssayExam\Controllers\EssayExamController;
use PHPUnit\Framework\TestCase;

class EssayExamImportAnswerSectionTest extends TestCase
{
    public function test_answers_are_merged_into_questions_instead_of_creating_duplicate_questions(): void
    {
        $text = <<<'TXT'
I. BỘ ĐỀ THI
Đề số 1
Câu 1: (4,0 điểm)
Trình bày khái niệm khan hiếm.
Câu 2: (6,0 điểm)
Cho hàm cầu và hàm cung.
a) Xác định điểm cân bằng.
b) Vẽ đồ thị.
II. ĐÁP ÁN
Nội dung
Điểm
ĐỀ SỐ 1
Câu 1. Trình bày khái niệm khan hiếm.
a) Nêu định nghĩa.
1
- Nêu đúng nội dung cốt lõi.
0,5
Câu 2. Cho hàm cầu và hàm cung.
a) Cho QD = QS.
2
- Giải đúng phương trình.
0,5
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertCount(2, $rows);
        $this->assertSame(4.0, $rows[0]['points']);
        $this->assertSame(6.0, $rows[1]['points']);
        $this->assertSame('Trình bày khái niệm khan hiếm.', $rows[0]['content']);
        $this->assertSame("Cho hàm cầu và hàm cung.\na) Xác định điểm cân bằng.\nb) Vẽ đồ thị.", $rows[1]['content']);
        $this->assertStringContainsString('a) Nêu định nghĩa.', $rows[0]['answer']);
        $this->assertStringContainsString('a) Cho QD = QS.', $rows[1]['answer']);
        $this->assertStringNotContainsString('Trình bày khái niệm khan hiếm.', $rows[0]['answer']);
    }

    public function test_two_column_answer_table_joins_each_content_cell_with_its_point_cell(): void
    {
        $header = "I. BỘ CÂU HỎI\nĐề số 1\nCâu 1. Các giải pháp tăng cường chăm sóc người bệnh toàn diện.\nCâu 2. Nguyên tắc chung khi đi buồng.\nII. ĐÁP ÁN\nNội dung\tĐiểm\nĐỀ SỐ 1\t\n";
        // Bản cũ: mỗi ô một dòng. Bản mới: cả hàng trên một dòng, ô cách nhau bằng tab.
        $tables = [
            "Câu 1. Các giải pháp tăng cường chăm sóc người bệnh toàn diện\n4,0\n- Kiện toàn mạng lưới điều dưỡng và bảo đảm nhân lực.\n1,0\n- Thành lập Ban chỉ đạo chăm sóc toàn diện.\n1,0\n"
                ."Câu 2. Nguyên tắc chung khi đi buồng\n2,0\n- Đi buồng đúng giờ.\n2,0\n",
            "Câu 1. Các giải pháp tăng cường chăm sóc người bệnh toàn diện\t4,0\t\n- Kiện toàn mạng lưới điều dưỡng và bảo đảm nhân lực.\t1,0\t\n- Thành lập Ban chỉ đạo chăm sóc toàn diện.\t1,0\t\n"
                ."Câu 2. Nguyên tắc chung khi đi buồng\t2,0\t\n- Đi buồng đúng giờ.\t2,0\t\n",
        ];

        foreach ($tables as $table) {
            $rows = (new EssayExamController)->parseImportRows($header.$table);

            $this->assertCount(2, $rows);
            $this->assertSame(4.0, $rows[0]['points']);
            $this->assertSame(2.0, $rows[1]['points']);
            $this->assertSame(
                "- Kiện toàn mạng lưới điều dưỡng và bảo đảm nhân lực. [1,0 điểm]\n- Thành lập Ban chỉ đạo chăm sóc toàn diện. [1,0 điểm]",
                $rows[0]['answer']
            );
            $this->assertSame('- Đi buồng đúng giờ. [2,0 điểm]', $rows[1]['answer']);
        }
    }

    public function test_de_so_row_assigns_the_following_rows_to_that_paper(): void
    {
        $text = <<<'TXT'
I. BỘ CÂU HỎI
Đề số 1
Câu 1. Nội dung đề một.
Đề số 2
Câu 1. Nội dung đề hai.
II. ĐÁP ÁN
Nội dung	Điểm
ĐỀ SỐ 1	
Câu 1. Nội dung đề một	4,0
- Ý đề một.	1,0
ĐỀ SỐ 2	
Câu 1. Nội dung đề hai	2,0
+ Ý đề hai.	2,0
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertCount(2, $rows);
        $this->assertSame([1, 2], array_column($rows, 'paper'));
        $this->assertSame([4.0, 2.0], array_column($rows, 'points'));
        $this->assertSame('- Ý đề một. [1,0 điểm]', $rows[0]['answer']);
        $this->assertSame('+ Ý đề hai. [2,0 điểm]', $rows[1]['answer']);
    }

    public function test_answer_line_that_mentions_cau_number_is_not_taken_as_a_question_header(): void
    {
        $text = <<<'TXT'
I. BỘ CÂU HỎI
Đề số 1
Câu 1. Nội dung.
II. ĐÁP ÁN
Nội dung	Điểm
ĐỀ SỐ 1	
Câu 1. Nội dung.	2,0
- Ý của câu 1.	1,0
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertSame(2.0, $rows[0]['points']);
        $this->assertSame('- Ý của câu 1. [1,0 điểm]', $rows[0]['answer']);
    }

    public function test_answer_only_document_with_numbered_rubric_stays_one_answer(): void
    {
        $text = <<<'TXT'
II. ĐÁP ÁN
Câu 1. Trình bày khái niệm.
1. Ý thứ nhất.
2. Ý thứ hai.
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertCount(1, $rows);
        $this->assertStringContainsString('Ý thứ nhất.', $rows[0]['answer']);
        $this->assertStringContainsString('Ý thứ hai.', $rows[0]['answer']);
    }

    public function test_questions_without_type_label_survive_next_to_typed_questions(): void
    {
        $text = <<<'TXT'
Câu 1. [NHIỀU ĐÁP ÁN] Chọn số nguyên tố.
A. 2
B. 4
C. 5
ANSWER: A, C
Câu 2. Trình bày khái niệm.
ANSWER: Nội dung cần trình bày.
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertCount(2, $rows);
        $this->assertSame('Chọn số nguyên tố.', $rows[0]['content']);
        $this->assertSame('Trình bày khái niệm.', $rows[1]['content']);
    }

    public function test_bare_point_line_after_a_new_question_sets_that_questions_total(): void
    {
        $text = <<<'TXT'
I. BỘ CÂU HỎI
Đề số 1
Câu 1. Nội dung một.
Câu 2. Nội dung hai.
II. ĐÁP ÁN
ĐỀ SỐ 1
Câu 1. Nội dung một.
1. Ý của câu một.
Câu 2. Nội dung hai.
4,0
1
TXT;

        $rows = (new EssayExamController)->parseImportRows($text);

        $this->assertSame(1.0, $rows[0]['points']);
        $this->assertSame(4.0, $rows[1]['points']);
    }

    public function test_docx_table_rows_keep_both_columns_on_one_line(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'essay-docx').'.docx';
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl>'
            .'<w:tr><w:tc><w:p><w:r><w:t>Nội dung</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Điểm</w:t></w:r></w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:p><w:r><w:t>ĐỀ SỐ 1</w:t></w:r></w:p></w:tc><w:tc><w:p/></w:tc></w:tr>'
            .'<w:tr><w:tc><w:p><w:r><w:t>Câu 1. Nội dung</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>4,0</w:t></w:r></w:p></w:tc></w:tr>'
            .'</w:tbl></w:body></w:document>');
        $zip->close();

        try {
            $file = new class($path)
            {
                public function __construct(private string $path) {}

                public function getRealPath(): string
                {
                    return $this->path;
                }

                public function getClientOriginalExtension(): string
                {
                    return 'docx';
                }
            };
            $text = (new EssayExamController)->readImportText($file);

            $row = null;
            foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
                if (str_contains($line, 'Câu 1. Nội dung')) {
                    $row = $line;
                    break;
                }
            }
            $this->assertNotNull($row);
            $this->assertStringContainsString('4,0', $row);
        } finally {
            @unlink($path);
        }
    }
}
