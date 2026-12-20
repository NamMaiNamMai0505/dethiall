<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LmsQuestion extends Model
{
    use SoftDeletes;

    public const TYPE_MCQ = 'mcq';

    public const TYPE_MCQ_MULTI = 'mcq_multi';

    public const TYPE_TF = 'true_false';

    public const TYPE_FILL_SELECT = 'fill_select';

    public const TYPE_FILL_BLANK = 'fill_blank';

    public const TYPE_DRAG_DROP = 'drag_drop';

    public const TYPE_SHORT = 'short';

    public const BANK_TYPES = [
        self::TYPE_MCQ,
        self::TYPE_MCQ_MULTI,
        self::TYPE_TF,
        self::TYPE_FILL_SELECT,
        self::TYPE_FILL_BLANK,
        self::TYPE_DRAG_DROP,
        self::TYPE_SHORT,
    ];

    protected $table = 'lms_questions';

    protected $fillable = [
        'lms_question_bank_id', 'lms_lesson_id', 'type', 'stem', 'options', 'correct_answer', 'points', 'sort_order', 'difficulty',
    ];

    protected $casts = [
        'options' => 'array',
        'points' => 'float',
    ];

    /** Chỉ hiển thị nội dung câu hỏi, không kèm nhãn đề nguồn như "(Đề 2)". */
    public function getStemAttribute($value): string
    {
        $stem = (string) $value;
        $stem = preg_replace('/^\s*b(?:ài|ai)\s*\d+\s*[:.)-]\s*\d+\s*c(?:âu|au)\s*/iu', '', $stem) ?: $stem;
        $stem = preg_replace('/\s*\(\s*Đề\s*\d+\s*\)\s*$/iu', '', $stem) ?: $stem;
        return trim($stem);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(LmsQuestionBank::class, 'lms_question_bank_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class, 'lms_lesson_id');
    }

    public static function importedType(?string $type): ?string
    {
        return match (trim((string) $type)) {
            'multiple_choice', self::TYPE_MCQ => self::TYPE_MCQ,
            'multiple_choice_multi', 'multiple_answer', 'multi_select', self::TYPE_MCQ_MULTI => self::TYPE_MCQ_MULTI,
            self::TYPE_TF => self::TYPE_TF,
            'fill_in_select', 'select_blank', self::TYPE_FILL_SELECT => self::TYPE_FILL_SELECT,
            'fill_in_blank', 'fill_in', self::TYPE_FILL_BLANK => self::TYPE_FILL_BLANK,
            'dragdrop', 'matching', self::TYPE_DRAG_DROP => self::TYPE_DRAG_DROP,
            self::TYPE_SHORT => self::TYPE_SHORT,
            default => null,
        };
    }

    /** Chuyển một dòng import sang payload lưu ngân hàng; null khi dữ liệu không hợp lệ. */
    public static function payloadFromImportedRow(array $row): ?array
    {
        $type = self::importedType($row['question_type'] ?? null);
        $stem = trim((string) ($row['content'] ?? $row['stem'] ?? ''));
        if (! $type || ! in_array($type, self::BANK_TYPES, true) || $stem === '') {
            return null;
        }

        $options = array_values(array_filter(array_map(
            fn ($option) => trim((string) $option),
            array_values((array) ($row['options'] ?? []))
        ), fn ($option) => $option !== ''));
        if (in_array($type, [self::TYPE_MCQ, self::TYPE_MCQ_MULTI, self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)
            && count($options) < 2) {
            return null;
        }

        $answer = self::normalizeAnswerForStorage($type, (string) ($row['answer'] ?? ''), $options, $stem);
        if ($answer === null || $answer === '') {
            return null;
        }

        return [
            'type' => $type,
            'stem' => $stem,
            'options' => in_array($type, [self::TYPE_MCQ, self::TYPE_MCQ_MULTI, self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)
                ? $options
                : null,
            'correct_answer' => $answer,
            'points' => max(0.01, (float) ($row['points'] ?? 1)),
        ];
    }

    public static function normalizeAnswerForStorage(string $type, string $answer, array $options, string $stem): ?string
    {
        $type = self::importedType($type) ?: $type;
        // File Word/đáp án hay dán kèm thang điểm "[1,0 điểm]" hoặc nhãn chỗ
        // trống "[1]" vào đáp án; phải bỏ trước khi tách/so khớp, nếu không
        // đáp án lưu xuống sẽ thành "Vmax [1,0 điểm]" và học viên gõ đúng
        // vẫn bị chấm sai.
        $answer = self::stripAnswerArtifacts($answer);
        if ($answer === '') {
            return null;
        }

        if ($type === self::TYPE_MCQ) {
            $keys = self::answerKeys($answer, $options);

            return count($keys) === 1 ? $keys[0] : null;
        }
        if ($type === self::TYPE_MCQ_MULTI) {
            $keys = self::answerKeys($answer, $options);
            sort($keys, SORT_NUMERIC);

            return count($keys) >= 2 ? implode(',', array_unique($keys)) : null;
        }
        if ($type === self::TYPE_TF) {
            return self::truthValue($answer);
        }
        if (in_array($type, [self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)) {
            $mapping = self::parseAnswerMapping($answer);
            $stored = [];
            foreach (self::blankNumbers($stem) as $blank) {
                $value = $mapping[$blank] ?? null;
                $key = $value === null ? null : self::optionIndex($value, $options);
                if ($key === null) {
                    return null;
                }
                $stored[] = $blank.'='.$key;
            }

            return $stored ? implode(',', $stored) : null;
        }
        if ($type === self::TYPE_FILL_BLANK) {
            $mapping = self::parseAnswerMapping($answer);
            $blanks = self::blankNumbers($stem);
            $stored = [];
            foreach ($blanks as $blank) {
                $value = trim((string) ($mapping[$blank] ?? ''));
                if ($value === '') {
                    return null;
                }
                $stored[] = $blank.'='.$value;
            }

            return count($stored) === 1 ? substr($stored[0], strpos($stored[0], '=') + 1) : implode(',', $stored);
        }

        return $answer;
    }

    public function isCorrect(mixed $answer): bool
    {
        if ($answer === null || $answer === '' || $answer === []) {
            return false;
        }
        $correct = self::stripAnswerArtifacts(trim((string) $this->correct_answer));

        if ($this->type === self::TYPE_MCQ) {
            $givenKey = self::optionIndex($answer, $this->optionList());
            $correctKey = self::optionIndex($correct, $this->optionList());

            return $givenKey !== null && $correctKey !== null && $givenKey === $correctKey;
        }
        if ($this->type === self::TYPE_MCQ_MULTI) {
            $givenKeys = self::answerKeys($answer, $this->optionList());
            $correctKeys = self::answerKeys($correct, $this->optionList());
            sort($givenKeys, SORT_NUMERIC);
            sort($correctKeys, SORT_NUMERIC);

            return $correctKeys !== [] && array_values(array_unique($givenKeys)) === array_values(array_unique($correctKeys));
        }
        if ($this->type === self::TYPE_TF) {
            return self::truthValue($answer) !== null && self::truthValue($answer) === self::truthValue($correct);
        }
        if (in_array($this->type, [self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)) {
            $given = self::submittedMapping($answer);
            $expected = self::parseAnswerMapping($correct);
            if (! $expected) {
                return false;
            }
            foreach ($expected as $blank => $value) {
                $givenKey = self::optionIndex($given[$blank] ?? null, $this->optionList());
                $expectedKey = self::optionIndex($value, $this->optionList());
                if ($givenKey === null || $expectedKey === null || $givenKey !== $expectedKey) {
                    return false;
                }
            }

            return true;
        }
        if (in_array($this->type, [self::TYPE_FILL_BLANK, self::TYPE_SHORT], true)) {
            $given = self::submittedMapping($answer);
            $expected = self::parseAnswerMapping($correct);
            if (! $expected) {
                return false;
            }
            foreach ($expected as $blank => $value) {
                // Một chỗ trống có thể nhận nhiều cách viết, ví dụ
                // "Vmax / V max / Vận tốc tối đa"; chỉ cần trùng MỘT biến thể.
                if (! self::matchesAnyVariant($given[$blank] ?? '', $value)) {
                    return false;
                }
            }

            return true;
        }

        return self::normalizeText((string) $answer) === self::normalizeText($correct);
    }

    public function correctAnswerLabel(): string
    {
        $options = $this->optionList();
        $correct = self::stripAnswerArtifacts(trim((string) $this->correct_answer));

        if (in_array($this->type, [self::TYPE_MCQ, self::TYPE_MCQ_MULTI], true)) {
            return implode(', ', array_map(fn ($key) => chr(65 + (int) $key), self::answerKeys($correct, $options)));
        }
        if ($this->type === self::TYPE_TF) {
            return self::truthValue($correct) === 'true' ? 'Đúng' : 'Sai';
        }
        if (in_array($this->type, [self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)) {
            return $this->mappingLabel(self::parseAnswerMapping($correct), true);
        }
        if ($this->type === self::TYPE_FILL_BLANK) {
            $mapping = self::parseAnswerMapping($correct);

            return count($mapping) === 1 && isset($mapping[1]) ? (string) $mapping[1] : $this->mappingLabel($mapping, false);
        }

        return $correct;
    }

    /** Giá trị gọn để đổ lại vào ô sửa câu hỏi. */
    public function correctAnswerInput(): string
    {
        $options = $this->optionList();
        $correct = self::stripAnswerArtifacts(trim((string) $this->correct_answer));
        if (in_array($this->type, [self::TYPE_MCQ, self::TYPE_MCQ_MULTI], true)) {
            return implode(', ', array_map(fn ($key) => chr(65 + (int) $key), self::answerKeys($correct, $options)));
        }
        if ($this->type === self::TYPE_TF) {
            return self::truthValue($correct) ?: 'true';
        }
        if (in_array($this->type, [self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)) {
            $mapping = self::parseAnswerMapping($correct);

            return collect($mapping)->map(function ($value, $blank) use ($options) {
                $key = self::optionIndex($value, $options);

                return $blank.'='.($key === null ? $value : chr(65 + (int) $key));
            })->implode(', ');
        }

        return $correct;
    }

    public function givenAnswerLabel(mixed $answer): string
    {
        if ($answer === null || $answer === '' || $answer === []) {
            return '';
        }
        $options = $this->optionList();
        if (in_array($this->type, [self::TYPE_MCQ, self::TYPE_MCQ_MULTI], true)) {
            return implode(', ', array_map(function ($key) use ($options) {
                $text = $options[(int) $key] ?? '';

                return chr(65 + (int) $key).($text !== '' ? '. '.$text : '');
            }, self::answerKeys($answer, $options)));
        }
        if ($this->type === self::TYPE_TF) {
            return self::truthValue($answer) === 'true' ? 'Đúng' : 'Sai';
        }
        if (in_array($this->type, [self::TYPE_FILL_SELECT, self::TYPE_DRAG_DROP], true)) {
            return $this->mappingLabel(self::submittedMapping($answer), true);
        }
        if ($this->type === self::TYPE_FILL_BLANK) {
            $mapping = self::submittedMapping($answer);
            $values = array_map(fn ($value) => self::stripAnswerArtifacts((string) $value), array_values($mapping));

            // Chỉ một chỗ trống thì hiển thị đúng đáp án học viên gõ, không
            // ghép thêm nhãn "[1]" (trước đây khung kết quả hiện
            // "[1] Vmax" khiến đáp án trông như bị dính ký tự lạ).
            return count($values) === 1 ? $values[0] : $this->mappingLabel($mapping, false);
        }

        return self::stripAnswerArtifacts((string) $answer);
    }

    public function fillBlankNumbers(): array
    {
        return self::blankNumbers($this->stem);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_MCQ => 'Trắc nghiệm',
            self::TYPE_MCQ_MULTI => 'Nhiều đáp án',
            self::TYPE_TF => 'Đúng / Sai',
            self::TYPE_FILL_SELECT => 'Chọn điền chỗ trống',
            self::TYPE_FILL_BLANK => 'Điền chỗ trống',
            self::TYPE_DRAG_DROP => 'Kéo thả',
            self::TYPE_SHORT => 'Điền ngắn',
            default => (string) $this->type,
        };
    }

    private function optionList(): array
    {
        return is_array($this->options) ? array_values($this->options) : [];
    }

    private function mappingLabel(array $mapping, bool $useOptions): string
    {
        $options = $this->optionList();
        $labels = [];
        foreach ($mapping as $blank => $value) {
            if ($useOptions) {
                $key = self::optionIndex($value, $options);
                $value = $key === null ? $value : ($options[(int) $key] ?? chr(65 + (int) $key));
            } else {
                $value = self::stripAnswerArtifacts((string) $value);
            }
            $labels[] = '['.$blank.'] '.$value;
        }

        return implode('; ', $labels);
    }

    private static function answerKeys(mixed $answer, array $options): array
    {
        $parts = is_array($answer)
            ? $answer
            : preg_split('~[,;|/+\s]+~u', self::stripAnswerArtifacts(trim((string) $answer)), -1, PREG_SPLIT_NO_EMPTY);
        $keys = [];
        foreach ($parts ?: [] as $part) {
            $key = self::optionIndex($part, $options);
            if ($key !== null) {
                $keys[] = $key;
            }
        }

        return array_values(array_unique($keys));
    }

    private static function optionIndex(mixed $value, array $options): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }
        // Đáp án cũ trong DB có thể còn dính thang điểm ("B [1,0 điểm]");
        // bỏ phần trang trí này để vẫn nhận ra phương án B.
        $value = self::stripAnswerArtifacts(trim((string) $value));
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d+$/', $value) && array_key_exists((int) $value, $options)) {
            return (string) (int) $value;
        }
        if (preg_match('/^[A-Z]$/i', $value)) {
            $index = ord(strtoupper($value)) - 65;
            if (array_key_exists($index, $options)) {
                return (string) $index;
            }
        }
        foreach ($options as $index => $option) {
            if (self::normalizeText((string) $option) === self::normalizeText($value)) {
                return (string) $index;
            }
        }

        return null;
    }

    private static function parseAnswerMapping(string $answer): array
    {
        $answer = self::stripAnswerArtifacts(trim($answer));
        if ($answer === '') {
            return [];
        }
        $mapping = [];
        if (preg_match_all('/(?:^|[\r\n;,]+)\s*\[?(\d+)\]?\s*[=:]\s*(.+?)(?=(?:[\r\n;,]+)\s*\[?\d+\]?\s*[=:]|$)/us', $answer, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $mapping[(int) $match[1]] = self::stripAnswerArtifacts(trim($match[2]));
            }
        }

        return $mapping ?: [1 => $answer];
    }

    private static function submittedMapping(mixed $answer): array
    {
        if (is_array($answer)) {
            $mapping = [];
            foreach ($answer as $blank => $value) {
                if (is_array($value)) {
                    continue;
                }
                $blank = (int) preg_replace('/\D+/', '', (string) $blank);
                $mapping[$blank ?: 1] = trim((string) $value);
            }

            return $mapping;
        }

        return self::parseAnswerMapping((string) $answer);
    }

    private static function blankNumbers(string $stem): array
    {
        preg_match_all('/\[(\d+)\]/u', $stem, $matches);
        $blanks = array_values(array_unique(array_map('intval', $matches[1] ?? [])));
        if (! $blanks) {
            return [1];
        }
        sort($blanks);

        return $blanks;
    }

    private static function truthValue(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        $probe = self::normalizeText((string) $value);

        return match ($probe) {
            'true', '1', 'dung', 'đúng', 'd', 'đ', 'yes', 'co', 'có' => 'true',
            'false', '0', 'sai', 's', 'no', 'khong', 'không' => 'false',
            default => null,
        };
    }

    private static function normalizeText(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');

        return preg_replace('/\s+/u', ' ', $value) ?: '';
    }

    /**
     * Bỏ phần "trang trí" mà file Word / ngân hàng cũ dán kèm vào đáp án:
     * thang điểm "[1,0 điểm]", "[2 đ]" và nhãn chỗ trống "[1] " đứng trước
     * giá trị. Nhờ vậy đáp án cũ trong DB vẫn được nhận đúng mà không phải
     * sửa dữ liệu.
     */
    public static function stripAnswerArtifacts(string $value): string
    {
        $replacements = [
            ['/\[\s*\d+(?:[.,]\d+)?\s*(?:điểm|diem|đ|d)\s*\]/iu', ' '],
            ['/\(\s*\d+(?:[.,]\d+)?\s*(?:điểm|diem|đ|d)\s*\)/iu', ' '],
            ['/(^|[\r\n;|,])[ \t]*\[\s*\d+\s*\][ \t]*(?=[^\s=:])/u', '$1 '],
        ];
        foreach ($replacements as [$pattern, $replacement]) {
            $value = preg_replace($pattern, $replacement, $value) ?? $value;
        }

        return trim(preg_replace('/[ \t]{2,}/u', ' ', $value) ?? $value);
    }

    /**
     * Các cách viết được chấp nhận cho một chỗ trống, tách bằng "|", ";",
     * xuống dòng, hoặc "/" có khoảng trắng đi kèm (để "km/h" vẫn là một
     * đáp án nguyên vẹn, không bị cắt thành "km" và "h").
     */
    private static function answerVariants(string $value): array
    {
        $value = self::stripAnswerArtifacts($value);
        if ($value === '') {
            return [];
        }
        $parts = preg_split('/[ \t]*[|;][ \t]*|[\r\n]+|[ \t]+\/[ \t]*|[ \t]*\/[ \t]+/u', $value) ?: [];
        $variants = array_values(array_filter(array_map('trim', $parts), fn ($part) => $part !== ''));

        return $variants ?: [$value];
    }

    /** So khớp đáp án điền chỗ trống: trùng bất kỳ biến thể nào là đúng. */
    private static function matchesAnyVariant(mixed $given, string $expected): bool
    {
        $given = self::normalizeAnswerValue((string) (is_array($given) ? reset($given) : $given));
        if ($given === '') {
            return false;
        }
        $givenCompact = preg_replace('/\s+/u', '', $given) ?: $given;
        foreach (self::answerVariants($expected) as $variant) {
            $variant = self::normalizeAnswerValue($variant);
            if ($variant === '') {
                continue;
            }
            if ($variant === $given) {
                return true;
            }
            // "V max" và "Vmax" được coi là một.
            if ((preg_replace('/\s+/u', '', $variant) ?: $variant) === $givenCompact) {
                return true;
            }
        }

        return false;
    }

    private static function normalizeAnswerValue(string $value): string
    {
        $value = self::stripAnswerArtifacts($value);
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['“', '”', '‘', '’', '"', "'"], '', $value);

        return trim(preg_replace('/\s+/u', ' ', $value) ?: '');
    }
}
