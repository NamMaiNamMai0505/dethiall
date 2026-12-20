<?php

namespace Modules\EssayExam\Services;

use App\Models\DigitalSignature;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Modules\EssayExam\Models\EssayExam;
use Modules\EssayExam\Models\EssayExamApprovalDocument;
use Modules\EssayExam\Models\EssayExamWorkflowLog;
use Modules\ExportTemplates\Contracts\DocumentConverterInterface;
use PhpOffice\PhpWord\TemplateProcessor;

class EssayExamTemplateSigner
{
    /**
     * Job title lines Word templates print above a signature. They must never be
     * reused as the rank prefix of the signer's name.
     */
    private const SIGNER_HEADING_PATTERN = '(?:KT\.\s*)?(?:PHÓ\s+)?HIỆU\s*TRƯ[ỞỜ]NG(?:\s+ĐÀO\s+TẠO)?|CHỦ\s+NHIỆM(?:\s+KHOA)?|GIẢNG\s+VIÊN(?:\s+(?:SOẠN|BIÊN\s*SOẠN))?|TRƯ[ỞỜ]NG\s+(?:BAN|PHÒNG|KHOA)';

    public function hasUsableSignature(?User $user): bool
    {
        return (bool) $this->activeSignature($user)?->absoluteImagePath();
    }

    public function supports(EssayExam $exam): bool
    {
        $path = $this->templatePath($exam);
        if (! $path || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'docx') {
            return false;
        }
        $disk = Storage::disk(Storage::disk('local')->exists($path) ? 'local' : 'public');
        if (! $disk->exists($path)) {
            return false;
        }
        try {
            // Word may split ${...} across runs when a teacher edits the file.
            // TemplateProcessor repairs those macros before reporting them.
            $variables = (new TemplateProcessor($disk->path($path)))->getVariables();
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }

        return count(array_intersect(['bgh_signature', 'faculty_signature', 'teacher_signature'], $variables)) === 3
            || $this->canNormalizeLegacy($disk->path($path));
    }

    public function renderPdf(EssayExam $exam, ?User $approver = null, array $approvalSignature = []): ?string
    {
        return $this->renderDocument($exam, $approver, $approvalSignature)['pdf'];
    }

    public function syncImportedDocument(EssayExam $exam, ?User $approver = null, array $approvalSignature = []): void
    {
        if (! $this->supports($exam)) {
            return;
        }
        $this->prepareMaster($exam);
        $rendered = $this->renderDocument($exam, $approver, $approvalSignature);
        $exam->update(['source_document_path' => $rendered['word'], 'source_pdf_path' => $rendered['pdf']]);
        if ($exam->status === 'APPROVED') {
            EssayExamApprovalDocument::query()->where('essay_exam_id', $exam->id)
                ->update(['document_path' => $rendered['pdf']]);
        }
    }

    private function renderDocument(EssayExam $exam, ?User $approver = null, array $approvalSignature = []): array
    {
        $this->prepareMaster($exam);
        $path = $this->templatePath($exam);
        $disk = Storage::disk(Storage::disk('local')->exists($path) ? 'local' : 'public');
        $source = $disk->path($path);
        $exam->loadMissing(['subject', 'class']);
        $teacher = $exam->created_by_user_id ? User::find($exam->created_by_user_id) : null;
        $lastSubmitId = EssayExamWorkflowLog::query()->where('essay_exam_id', $exam->id)
            ->where('action', 'SUBMIT')->max('id') ?: 0;
        $facultyId = EssayExamWorkflowLog::query()->where('essay_exam_id', $exam->id)
            ->where('action', 'APPROVE')->where('to_status', 'PENDING_EXAM_OFFICE')
            ->where('id', '>', $lastSubmitId)
            ->latest('id')->value('actor_user_id');
        $faculty = $facultyId ? User::find($facultyId) : null;

        $template = new TemplateProcessor($source);
        $teacherSignature = $this->activeSignature($teacher);
        $facultySignature = $this->activeSignature($faculty);
        $template->setValue('subject_name', $exam->subject?->name ?: '');
        $template->setValue('class_name', $exam->class?->name ?: '');
        $documentDate = ($exam->created_at ?: now())->copy()->timezone('Asia/Ho_Chi_Minh');
        $approvalDate = $exam->approved_at
            ? $exam->approved_at->copy()->timezone('Asia/Ho_Chi_Minh')
            : (($approver && ! empty($approvalSignature['path'])) ? now()->timezone('Asia/Ho_Chi_Minh') : null);
        $template->setValue('document_date', 'TP. Hồ Chí Minh, ngày '.$documentDate->day.' tháng '.$documentDate->month.' năm '.$documentDate->year);
        $template->setValue('approval_date', $approvalDate
            ? 'Ngày '.$approvalDate->day.' tháng '.$approvalDate->month.' năm '.$approvalDate->year
            : 'Ngày ..... tháng ..... năm .....');
        $template->setValue('bgh_rank_name', $this->signerCaption(
            $approver, $approvalSignature['display_name'] ?? null, $approvalSignature['role_line2'] ?? null
        ));
        $template->setValue('faculty_rank_name', $this->signerCaption(
            $faculty, $facultySignature?->display_name, $facultySignature?->role_line2
        ));
        $template->setValue('teacher_rank_name', $this->signerCaption(
            $teacher, $teacherSignature?->display_name, $teacherSignature?->role_line2
        ));
        $this->fillImage($template, 'bgh_signature', $this->imagePath($approvalSignature['path'] ?? null));
        $this->fillImage($template, 'faculty_signature', $facultySignature?->absoluteImagePath());
        $this->fillImage($template, 'teacher_signature', $teacherSignature?->absoluteImagePath());

        $directory = 'essay-exam/signed-pdfs/'.now()->format('Y/m');
        Storage::disk('local')->makeDirectory($directory);
        $stem = 'signed-template-'.$exam->id.'-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4));
        $wordPath = $directory.'/'.$stem.'.docx';
        $pdfPath = $directory.'/'.$stem.'.pdf';
        $template->saveAs(Storage::disk('local')->path($wordPath));
        app(DocumentConverterInterface::class)->convert(
            Storage::disk('local')->path($wordPath), 'pdf', Storage::disk('local')->path($pdfPath)
        );
        if (! Storage::disk('local')->exists($pdfPath)) {
            throw new \RuntimeException('Không tạo được PDF từ mẫu đề đã ký.');
        }

        return ['word' => $wordPath, 'pdf' => $pdfPath];
    }

    private function masterPath(EssayExam $exam): string
    {
        return 'essay-exam/templates/'.$exam->id.'.docx';
    }

    private function templatePath(EssayExam $exam): ?string
    {
        $master = $this->masterPath($exam);

        return Storage::disk('local')->exists($master) ? $master : $exam->source_document_path;
    }

    private function prepareMaster(EssayExam $exam): void
    {
        $master = $this->masterPath($exam);
        if (Storage::disk('local')->exists($master)) {
            $this->normalizeDateFields(Storage::disk('local')->path($master));
            $this->centerSignaturePlaceholders(Storage::disk('local')->path($master));
            $this->trimTrailingBlankParagraphs(Storage::disk('local')->path($master));

            return;
        }
        $current = $exam->source_document_path;
        $disk = Storage::disk('local')->exists($current) ? 'local' : 'public';
        Storage::disk('local')->makeDirectory(dirname($master));
        $temporary = 'essay-exam/templates/'.$exam->id.'-'.bin2hex(random_bytes(4)).'.docx';
        Storage::disk('local')->put($temporary, Storage::disk($disk)->get($current));
        try {
            $variables = (new TemplateProcessor(Storage::disk('local')->path($temporary)))->getVariables();
            if (count(array_intersect(['bgh_signature', 'faculty_signature', 'teacher_signature'], $variables)) !== 3) {
                $this->normalizeLegacy(Storage::disk('local')->path($temporary));
            }
            $this->normalizeDateFields(Storage::disk('local')->path($temporary));
            $this->centerSignaturePlaceholders(Storage::disk('local')->path($temporary));
            $this->trimTrailingBlankParagraphs(Storage::disk('local')->path($temporary));
            if (! Storage::disk('local')->move($temporary, $master)) {
                throw new \RuntimeException('Không lưu được bản mẫu gốc của đề thi.');
            }
        } finally {
            Storage::disk('local')->delete($temporary);
        }
    }

    private function canNormalizeLegacy(string $path): bool
    {
        return $this->legacyDocument($path) !== null;
    }

    private function legacyDocument(string $path): ?array
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! $xml) {
            return null;
        }
        $document = new \DOMDocument;
        if (! @$document->loadXML($xml)) {
            return null;
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $headings = ['bgh' => 'PHÓ HIỆU TRƯỞNG ĐÀO TẠO', 'teacher' => 'GIẢNG VIÊN SOẠN', 'faculty' => 'CHỦ NHIỆM KHOA'];
        $matches = [];
        foreach ($xpath->query('//w:body//w:tc/w:p') as $paragraph) {
            $value = trim($paragraph->textContent);
            foreach ($headings as $role => $heading) {
                if ($value === $heading) {
                    $matches[$role] = $paragraph;
                }
            }
        }

        return count($matches) === 3 ? [$document, $xpath, $matches] : null;
    }

    private function normalizeLegacy(string $path): void
    {
        $parts = $this->legacyDocument($path);
        if (! $parts) {
            throw new \RuntimeException('Mẫu đề cũ không có đủ ba ô ký.');
        }
        [$document, $xpath, $headings] = $parts;
        foreach ($headings as $role => $heading) {
            $blanks = [];
            $name = null;
            for ($paragraph = $heading->nextSibling; $paragraph; $paragraph = $paragraph->nextSibling) {
                if ($paragraph->nodeName !== 'w:p') {
                    continue;
                }
                if (trim($paragraph->textContent) === '') {
                    $blanks[] = $paragraph;
                } elseif (trim($paragraph->textContent) !== '') {
                    $name = $paragraph;
                    break;
                }
            }
            if (! $name) {
                throw new \RuntimeException('Thiếu dòng tên trong ô ký '.$role);
            }
            if (! $blanks) {
                $paragraph = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:p');
                $name->parentNode->insertBefore($paragraph, $name);
                $blanks[] = $paragraph;
            }
            $blank = $blanks[min(1, count($blanks) - 1)];
            $run = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:r');
            $text = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:t');
            $text->textContent = '${'.$role.'_signature}';
            $run->appendChild($text);
            $blank->appendChild($run);
            $texts = $xpath->query('.//w:t', $name);
            $texts->item(0)->textContent = '${'.$role.'_rank_name}';
            for ($i = 1; $i < $texts->length; $i++) {
                $texts->item($i)->textContent = '';
            }
        }
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true || ! $zip->addFromString('word/document.xml', $document->saveXML())) {
            throw new \RuntimeException('Không cập nhật được ô ký trong mẫu đề cũ.');
        }
        $zip->close();
    }

    private function centerSignaturePlaceholders(string $path): void
    {
        $parts = $this->legacyDocument($path);
        if (! $parts) {
            return;
        }
        [$document, $xpath, $headings] = $parts;
        $changed = false;
        foreach ($headings as $role => $heading) {
            $macro = '${'.$role.'_signature}';
            $slots = [];
            $source = null;
            for ($paragraph = $heading->nextSibling; $paragraph; $paragraph = $paragraph->nextSibling) {
                if ($paragraph->nodeName !== 'w:p') {
                    continue;
                }
                $value = trim($paragraph->textContent);
                if ($value !== '' && $value !== $macro) {
                    break;
                }
                $slots[] = $paragraph;
                if ($value === $macro) {
                    $source = $paragraph;
                }
            }
            if (! $source || count($slots) < 2) {
                continue;
            }
            $target = $slots[1];
            if ($source->isSameNode($target)) {
                continue;
            }
            foreach (iterator_to_array($xpath->query('./w:r', $source)) as $run) {
                if (str_contains($run->textContent, $macro)) {
                    $target->appendChild($run);
                    $changed = true;
                }
            }
        }
        if (! $changed) {
            return;
        }
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true || ! $zip->addFromString('word/document.xml', $document->saveXML())) {
            throw new \RuntimeException('Không căn được chữ ký trong mẫu Word.');
        }
        $zip->close();
    }

    /**
     * Bỏ các dòng trống ở cuối ô bảng. Ô ký duyệt thường còn 2-3 dòng trống sau
     * tên người ký; chúng không có chữ nhưng vẫn chiếm chỗ, đẩy "I. BỘ ĐỀ THI"
     * xuống và tạo khoảng trắng rất lớn trên bản in.
     */
    private function trimTrailingBlankParagraphs(string $path): void
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return;
        }
        $xml = $zip->getFromName('word/document.xml');
        $document = new \DOMDocument;
        if (! $xml || ! @$document->loadXML($xml)) {
            $zip->close();

            return;
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $changed = false;
        foreach ($xpath->query('//w:body//w:tc') as $cell) {
            if (! preg_match('/\$\{[a-z0-9_]+_(?:signature|rank_name)\}/iu', $cell->textContent)) {
                continue;
            }
            $lastElement = null;
            foreach ($cell->childNodes as $child) {
                if ($child instanceof \DOMElement) {
                    $lastElement = $child;
                }
            }
            // Ô bảng phải kết thúc bằng đoạn văn; ô có bảng lồng hoặc kết thúc bằng
            // phần tử khác đoạn văn thì để nguyên để không tạo DOCX sai cấu trúc.
            if ($xpath->query('./w:tbl', $cell)->length > 0 || ($lastElement !== null && $lastElement->nodeName !== 'w:p')) {
                continue;
            }
            $paragraphs = [];
            foreach ($cell->childNodes as $child) {
                if ($child->nodeName === 'w:p') {
                    $paragraphs[] = $child;
                }
            }
            $lastContent = null;
            foreach ($paragraphs as $index => $paragraph) {
                $hasMedia = $xpath->query('.//w:drawing | .//w:pict', $paragraph)->length > 0;
                if ($hasMedia || trim($paragraph->textContent) !== '') {
                    $lastContent = $index;
                }
            }
            if ($lastContent === null) {
                continue;
            }
            for ($index = count($paragraphs) - 1; $index > $lastContent; $index--) {
                $paragraphs[$index]->parentNode->removeChild($paragraphs[$index]);
                $changed = true;
            }
        }
        if (! $changed) {
            $zip->close();

            return;
        }
        if (! $zip->addFromString('word/document.xml', $document->saveXML())) {
            $zip->close();

            return;
        }
        $zip->close();
    }

    private function normalizeDateFields(string $path): void
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Không đọc được ngày trong mẫu Word.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $document = new \DOMDocument;
        if (! $xml || ! $document->loadXML($xml)) {
            $zip->close();
            throw new \RuntimeException('Không đọc được nội dung mẫu Word.');
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $changed = false;
        foreach ($xpath->query('//w:body//w:p') as $paragraph) {
            // Word tabs/newlines/dots do not end up in textContent, so templates that
            // leave the date blank with tabs or dotted blanks used to stay unfilled.
            $value = $this->paragraphPlainText($paragraph);
            $key = preg_match('/^TP\.\s*Hồ Chí Minh\s*,?\s*ngày[\s.\x{00A0}]*tháng[\s.\x{00A0}]*năm[\s.\x{00A0}]*(?:20\.{4}|\d{4})?[\s.\x{00A0}]*$/iu', $value)
                ? 'document_date'
                : (preg_match('/^Ngày[\s.\x{00A0}]*tháng[\s.\x{00A0}]*năm[\s.\x{00A0}]*(?:\d{4}|20\.{4})?[\s.\x{00A0}]*$/iu', $value) ? 'approval_date' : null);
            if (! $key) {
                continue;
            }
            $texts = $xpath->query('.//w:t', $paragraph);
            if (! $texts->length) {
                continue;
            }
            $texts->item(0)->textContent = '${'.$key.'}';
            for ($i = 1; $i < $texts->length; $i++) {
                $texts->item($i)->textContent = '';
            }
            foreach (iterator_to_array($xpath->query('.//w:tab | .//w:br | .//w:cr', $paragraph)) as $node) {
                $node->parentNode->removeChild($node);
            }
            $changed = true;
        }
        if ($changed && ! $zip->addFromString('word/document.xml', $document->saveXML())) {
            $zip->close();
            throw new \RuntimeException('Không lưu được ngày trong mẫu Word.');
        }
        $zip->close();
    }

    private function paragraphPlainText(\DOMNode $paragraph): string
    {
        $text = '';
        foreach ($paragraph->getElementsByTagName('*') as $node) {
            if ($node->localName === 't') {
                $text .= $node->textContent;
            } elseif (in_array($node->localName, ['tab', 'br', 'cr'], true)) {
                $text .= ' ';
            }
        }
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function activeSignature(?User $user): ?DigitalSignature
    {
        if (! $user) {
            return null;
        }

        return DigitalSignature::query()->active()->forUser((int) $user->id)
            ->orderByDesc('is_default')->orderBy('sort_order')->orderByDesc('id')->get()
            ->first(fn (DigitalSignature $signature) => (bool) $signature->absoluteImagePath());
    }

    private function signerCaption(?User $user, ?string $signatureName, ?string $signatureRank): string
    {
        $name = $this->stripSignerHeading(trim((string) ($signatureName ?: $user?->name)));
        if ($name === '') {
            return '';
        }
        $rank = '';
        if ($user) {
            $user->loadMissing(['militaryRank']);
            $rank = $this->stripSignerHeading(trim((string) ($user->militaryRank?->name ?: '')));
        }
        if ($rank === '') {
            // The signature's second role line is a job title ("PHÓ HIỆU TRƯỞNG ĐÀO TẠO"),
            // never a rank: echoing it under the signature duplicates the Word heading.
            $candidate = $this->stripSignerHeading(trim((string) $signatureRank));
            if ($candidate !== '' && ! $this->isSignerHeading($candidate)) {
                $rank = $candidate;
            }
        }

        return $rank !== '' && mb_stripos($name, $rank) === 0 ? $name : trim($rank.' '.$name);
    }

    private function isSignerHeading(string $value): bool
    {
        return preg_match('/'.self::SIGNER_HEADING_PATTERN.'/iu', $value) === 1;
    }

    private function stripSignerHeading(string $value): string
    {
        $pattern = '/^[\s.,:;\-]*(?:'.self::SIGNER_HEADING_PATTERN.')[\s.,:;\-]*/iu';
        for ($i = 0; $i < 4; $i++) {
            $stripped = preg_replace($pattern, '', $value);
            if (! is_string($stripped) || $stripped === $value) {
                break;
            }
            $value = $stripped;
        }

        return trim($value);
    }

    private function imagePath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        foreach ([Storage::disk('local')->path($path), Storage::disk('public')->path($path), public_path($path), public_path('images/'.$path), $path] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function fillImage(TemplateProcessor $template, string $key, ?string $path): void
    {
        if ($path && is_file($path)) {
            $template->setImageValue($key, [
                'path' => $path,
                'width' => $key === 'bgh_signature' ? 150 : 170,
                'height' => $key === 'bgh_signature' ? 55 : 65,
                'ratio' => true,
            ]);
        } else {
            $template->setValue($key, '');
        }
    }
}
