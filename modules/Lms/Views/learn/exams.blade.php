@extends('layouts.lms-learner')

@section('title', 'Bài thi — '.$course->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/lms-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/lms-exam.css') }}">
@endpush

@section('content')
    <div class="ex ex-page" data-theme="light">
        <div class="ex-wrap">
            <a href="{{ route('lms.learn.courses.show', $course) }}" class="ex-back">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Phòng học
            </a>

            <header class="mt-3">
                <p class="ex-eyebrow"><i class="bi bi-journal-check" aria-hidden="true"></i> Kiểm tra trực tuyến</p>
                <h1 class="ex-title">Bài thi online</h1>
                <p class="ex-lead">{{ $course->title }} — mở bài, theo dõi thời gian và nộp khi hoàn tất.</p>
            </header>

            <div class="ex-list">
                @forelse($exams as $exam)
                    <article class="ex-exam">
                        <span class="ex-exam-glyph" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
                        <div>
                            <h2 class="ex-exam-title">{{ $exam->title }}</h2>
                            <div class="ex-exam-meta">
                                <span class="ex-chip"><i class="bi bi-clock" aria-hidden="true"></i> {{ $exam->duration_minutes }} phút</span>
                                <span class="ex-chip">{{ $exam->max_attempts }} lần làm</span>
                                @if($exam->proctor_basic)
                                    <span class="ex-chip ex-chip-warning"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Giám sát</span>
                                @endif
                                @if($exam->isOpenNow())
                                    <span class="ex-chip ex-chip-success"><i class="bi bi-broadcast" aria-hidden="true"></i> Đang mở</span>
                                @else
                                    <span class="ex-chip">Chưa mở / đã đóng</span>
                                @endif
                            </div>
                        </div>
                        <div class="ex-exam-status">
                            @if($exam->isOpenNow())
                                <form method="POST" action="{{ route('lms.learn.exams.start', [$course, $exam]) }}">
                                    @csrf
                                    <button type="submit" class="ex-btn ex-btn-primary">
                                        Làm bài <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @else
                                <button type="button" class="ex-btn" disabled>Chưa mở</button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="ex-card" style="text-align:center">
                        <p class="ex-exam-title">Chưa có bài thi</p>
                        <p class="ex-hint">Khi giảng viên công bố bài thi, bài sẽ xuất hiện tại đây.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/lms-exam.js') }}" defer></script>
@endpush
