@extends('layouts.lms-learner')

@section('title', 'Kết quả thi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/lms-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/lms-exam.css') }}">
@endpush

@section('content')
    @php
        $maxScore = (float) ($attempt->max_score ?? 0);
        $rawScore = (float) ($attempt->score ?? 0);
        $scale10 = $maxScore > 0 ? round(($rawScore / $maxScore) * 10, 2) : 0;
        $passScore = (float) ($exam->pass_score ?? 5);
        $isGraded = $attempt->status === 'graded';
        $canSeeScore = $canSeeScore ?? true;
        $isPass = $isGraded && $scale10 >= $passScore;
        $statusLabel = match ($attempt->status) {
            'graded' => $isPass ? 'Đạt' : 'Chưa đạt',
            'submitted' => 'Đã nộp — đang chấm',
            'in_progress' => 'Đang làm bài',
            default => $attempt->status,
        };
        $correctCount = $details->where('is_correct', true)->count();
    @endphp

    <div class="ex ex-page" data-theme="light" data-exam-page="result">
        <div class="ex-wrap" style="max-width: 860px">
            <a href="{{ route('lms.learn.courses.show', $course) }}" class="ex-back">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Về phòng học
            </a>

            <section class="ex-hero mt-3">
                <p class="ex-eyebrow"><i class="bi bi-patch-check" aria-hidden="true"></i> Kết quả bài thi</p>
                <h1 class="ex-title" style="font-size: clamp(var(--ds-font-size-23), 3vw, var(--ds-font-size-28))">{{ $exam->title }}</h1>
                <p class="ex-hint">{{ $course->title }}</p>

                @if($isGraded && $canSeeScore)
                    <div class="ex-score {{ $isPass ? '' : 'is-fail' }}" data-score-ring data-score="{{ $scale10 }}" data-out-of="10">
                        <svg viewBox="0 0 168 168" aria-hidden="true">
                            <circle class="ex-score-track" cx="84" cy="84" r="70"></circle>
                            <circle class="ex-score-fill" cx="84" cy="84" r="70"></circle>
                        </svg>
                        <div class="ex-score-value">
                            <span class="ex-score-number" data-score-number>{{ number_format($scale10, 2) }}</span>
                            <span class="ex-score-scale">/ 10 điểm</span>
                        </div>
                    </div>

                    <div class="ex-hero-meta">
                        <span class="ex-chip {{ $isPass ? 'ex-chip-success' : 'ex-chip-danger' }}">
                            <i class="bi {{ $isPass ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-hidden="true"></i>
                            {{ $statusLabel }} · mức đạt {{ number_format($passScore, 1) }}/10
                        </span>
                        <span class="ex-chip">Đúng {{ $correctCount }}/{{ $details->count() }} câu</span>
                    </div>

                    <dl class="ex-stats">
                        <div class="ex-stat">
                            <dt>Điểm thô</dt>
                            <dd>{{ number_format($rawScore, 2) }} / {{ number_format($maxScore, 2) }}</dd>
                        </div>
                        <div class="ex-stat">
                            <dt>Nộp lúc</dt>
                            <dd>{{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="ex-hero-meta" style="margin-top: var(--ds-space-24)">
                        <span class="ex-chip {{ $isGraded ? 'ex-chip-success' : 'ex-chip-warning' }}">
                            <i class="bi {{ $isGraded ? 'bi-check-circle-fill' : 'bi-hourglass-split' }}" aria-hidden="true"></i>
                            {{ $statusLabel }}
                        </span>
                    </div>
                    <p class="ex-hint" style="margin-top: var(--ds-space-12)">
                        Bài thi đã được nộp. Điểm sẽ được công bố sau.
                    </p>
                @endif

                @if($isGraded && $canSeeScore && $details->isNotEmpty())
                    <button type="button" id="btn-toggle-detail" class="ex-btn ex-btn-primary mt-4" aria-expanded="false" aria-controls="exam-detail">
                        <i class="bi bi-list-check" aria-hidden="true"></i>
                        <span data-toggle-label>Xem chi tiết bài thi</span>
                    </button>
                @endif
            </section>

            @if($isGraded && $canSeeScore && $details->isNotEmpty())
                <div id="exam-detail" class="ex-detail" hidden>
                    @foreach($details as $i => $row)
                        <article class="ex-answer {{ $row['is_correct'] ? '' : 'is-wrong' }}">
                            <div class="ex-answer-head">
                                <span class="ex-answer-mark" aria-hidden="true">
                                    <i class="bi {{ $row['is_correct'] ? 'bi-check-lg' : 'bi-x-lg' }}"></i>
                                </span>
                                <div>
                                    <p class="ex-answer-text">Câu {{ $i + 1 }}. {{ $row['question']->stem }}</p>
                                    <div class="ex-answer-line">
                                        <span>Bạn chọn:</span>
                                        <b class="{{ $row['is_correct'] ? '' : 'ex-danger-text' }}">{{ $row['given_label'] ?? '— (bỏ trống)' }}</b>
                                    </div>
                                    @if(! $row['is_correct'])
                                        <div class="ex-answer-line">
                                            <span>Đáp án đúng:</span>
                                            <b>{{ $row['correct_label'] }}</b>
                                        </div>
                                    @endif
                                    <div class="ex-answer-line">{{ $row['points'] }} điểm</div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/lms-exam.js') }}" defer></script>
@endpush
