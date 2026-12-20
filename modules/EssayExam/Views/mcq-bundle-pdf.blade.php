<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><style>
body { font-family: dejavusans, sans-serif; font-size: 10pt; line-height: 1.45; }
h1, h2 { text-align: center; margin: 0 0 10px; } h1 { font-size: 15pt; } h2 { font-size: 12pt; }
.meta { border-bottom: 1px solid #444; padding-bottom: 10px; margin-bottom: 16px; }
.paper { page-break-before: always; } .paper:first-of-type { page-break-before: auto; }
.question { margin: 12px 0; page-break-inside: avoid; } .option { margin-left: 16px; }
.type { color: #555; font-size: 8.5pt; }
.answers { margin-top: 18px; border-top: 1px solid #888; padding-top: 8px; }
</style></head><body>
@php($typeLabels = ['mcq' => 'Trắc nghiệm', 'multiple_choice' => 'Trắc nghiệm', 'mcq_multi' => 'Nhiều đáp án', 'fill_select' => 'Chọn điền chỗ trống', 'fill_blank' => 'Điền chỗ trống', 'true_false' => 'Đúng / Sai', 'drag_drop' => 'Kéo thả', 'short' => 'Điền ngắn'])
@foreach($papers as $index => $paper)
<div class="paper">
    <h1>BỘ ĐỀ TRẮC NGHIỆM</h1>
    <h2>Bài {{ $index + 1 }}: {{ $paper['lesson']->title }}</h2>
    <div class="meta">Môn: {{ $exam->subject?->name }} &nbsp; | &nbsp; Lớp: {{ $exam->class?->code ?: $exam->class?->name }}<br>
        Mã bộ đề: {{ $exam->code }} &nbsp; | &nbsp; Thời gian: {{ $exam->duration_minutes }} phút &nbsp; | &nbsp; {{ count($paper['rows']) }} câu</div>
    @foreach($paper['rows'] as $questionIndex => $row)
        @php($rowType = \Modules\Lms\Models\LmsQuestion::importedType($row['question_type'] ?? null))
        <div class="question"><strong>Câu {{ $questionIndex + 1 }}.</strong> @if($rowType)<span class="type">[{{ $typeLabels[$rowType] ?? $rowType }}]</span>@endif <span class="type">[{{ $row['difficulty'] ?? $exam->difficulty }}]</span> {!! nl2br(e($row['content'])) !!}
            @foreach(array_values($row['options'] ?? []) as $optionIndex => $option)
                <div class="option">{{ chr(65 + $optionIndex) }}. {{ $option }}</div>
            @endforeach
            @if($rowType === 'true_false')
                <div class="option">A. Đúng</div><div class="option">B. Sai</div>
            @endif
        </div>
    @endforeach
    <div class="answers"><strong>ĐÁP ÁN - BÀI {{ $index + 1 }}</strong><br>
        @foreach($paper['rows'] as $questionIndex => $row)
            {{ $questionIndex + 1 }}: {{ $row['answer'] }}@if(! $loop->last) &nbsp; | &nbsp; @endif
        @endforeach
    </div>
</div>
@endforeach
</body></html>
