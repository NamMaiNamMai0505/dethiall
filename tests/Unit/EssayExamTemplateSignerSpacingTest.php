<?php

namespace Tests\Unit;

use Modules\EssayExam\Services\EssayExamTemplateSigner;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\TemplateProcessor;
use Tests\TestCase;

class EssayExamTemplateSignerSpacingTest extends TestCase
{
    public function test_it_drops_blank_paragraphs_at_the_end_of_table_cells(): void
    {
        $path = $this->makeTemplate(['PHÊ DUYỆT', '${bgh_rank_name}', '', '', '']);

        $this->trimTrailingBlankParagraphs($path);

        $this->assertSame(['PHÊ DUYỆT', '${bgh_rank_name}'], $this->cellTexts($path));
        $this->assertContains('bgh_rank_name', (new TemplateProcessor($path))->getVariables());
    }

    public function test_it_leaves_cells_with_a_nested_table_untouched(): void
    {
        $path = sys_get_temp_dir().'/essay-signer-nested-'.bin2hex(random_bytes(4)).'.docx';
        $phpWord = new PhpWord;
        $cell = $phpWord->addSection()->addTable()->addRow()->addCell(6000);
        $cell->addText('${bgh_rank_name}');
        $cell->addTable()->addRow()->addCell(3000)->addText('bảng lồng');
        $cell->addText('');
        $cell->addText('');
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        $this->trimTrailingBlankParagraphs($path);

        // Giữ nguyên 3 đoạn văn; ô không được kết thúc bằng bảng (DOCX sai cấu trúc).
        $this->assertSame(['${bgh_rank_name}', '', ''], $this->cellTexts($path));
    }

    public function test_it_keeps_blank_paragraphs_used_as_signature_space(): void
    {
        $path = $this->makeTemplate(['PHÊ DUYỆT', '', '${bgh_signature}', '', '${bgh_rank_name}']);

        $this->trimTrailingBlankParagraphs($path);

        $this->assertSame(['PHÊ DUYỆT', '', '${bgh_signature}', '', '${bgh_rank_name}'], $this->cellTexts($path));
    }

    public function test_it_is_idempotent(): void
    {
        $path = $this->makeTemplate(['PHÊ DUYỆT', '${bgh_rank_name}', '', '']);

        $this->trimTrailingBlankParagraphs($path);
        $once = sha1_file($path);
        $this->trimTrailingBlankParagraphs($path);

        $this->assertSame($once, sha1_file($path));
    }

    /**
     * @param  array<int, string>  $texts
     */
    private function makeTemplate(array $texts): string
    {
        $path = sys_get_temp_dir().'/essay-signer-spacing-'.bin2hex(random_bytes(4)).'.docx';
        $phpWord = new PhpWord;
        $cell = $phpWord->addSection()->addTable()->addRow()->addCell(6000);

        foreach ($texts as $text) {
            $cell->addText($text);
        }

        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return $path;
    }

    private function trimTrailingBlankParagraphs(string $path): void
    {
        $method = new \ReflectionMethod(EssayExamTemplateSigner::class, 'trimTrailingBlankParagraphs');
        $method->setAccessible(true);
        $method->invoke(app(EssayExamTemplateSigner::class), $path);
    }

    /**
     * @return array<int, string>
     */
    private function cellTexts(string $path): array
    {
        $zip = new \ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $document = new \DOMDocument;
        $document->loadXML($xml);
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $texts = [];

        foreach ($xpath->query('/w:document/w:body/w:tbl[1]/w:tr[1]/w:tc[1]/w:p') as $paragraph) {
            $texts[] = trim($paragraph->textContent);
        }

        return $texts;
    }
}
