@extends('layouts.lms-learner')

@section('title', 'Làm bài — '.$exam->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/lms-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/lms-exam.css') }}">
@endpush

@section('content')
    @php
        $proctorOn = (bool) ($exam->proctor_basic || $exam->require_fullscreen);
        $heartbeatUrl = route('lms.learn.exams.proctor', [$course, $exam, $attempt]);
        $total = $ordered->count();
    @endphp

    <div class="ex ex-page" data-theme="light" data-exam-page="take"
         id="exam-root"
         data-proctor="{{ $proctorOn ? '1' : '0' }}"
         data-require-fs="{{ $exam->require_fullscreen ? '1' : '0' }}"
         data-auto-submit="{{ $exam->auto_submit_on_leave ? '1' : '0' }}"
         data-max-blur="{{ $exam->max_blur_events ?? '' }}"
         data-ends="{{ $endsAt?->toIso8601String() }}"
         data-duration="{{ (int) $exam->duration_minutes }}"
         data-heartbeat="{{ $heartbeatUrl }}"
         data-csrf="{{ csrf_token() }}">

        {{-- Thanh chrome trong suốt: nội dung cuộn bên dưới, đồng hồ luôn hiện. --}}
        <div class="ex-chrome" id="exam-header">
            <div class="ex-chrome-inner">
                <div class="ex-chrome-copy">
                    <p class="ex-eyebrow"><i class="bi bi-pencil-square" aria-hidden="true"></i> Đang làm bài</p>
                    <h1 class="ex-chrome-title">{{ $exam->title }}</h1>
                    <p class="ex-chrome-sub">{{ $total }} câu · {{ $exam->duration_minutes }} phút</p>
                </div>
                <div class="ex-chrome-actions">
                    <div class="ex-timer" id="exam-timer" data-state="normal" role="timer" aria-live="off" aria-label="Thời gian còn lại">
                        <span class="ex-timer-ring" aria-hidden="true">
                            <svg viewBox="0 0 40 40">
                                <circle class="ex-timer-track" cx="20" cy="20" r="18"></circle>
                                <circle class="ex-timer-fill" cx="20" cy="20" r="18"></circle>
                            </svg>
                        </span>
                        <span class="ex-timer-digits" id="exam-timer-text">--:--</span>
                    </div>
                    <button type="button" class="ex-nav-fab" id="ex-nav-open" aria-controls="ex-nav-sheet" aria-expanded="false">
                        <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Câu hỏi
                    </button>
                </div>
            </div>
        </div>

        <div class="ex-wrap">
            @if($proctorOn)
                <section class="ex-card" style="margin-bottom: var(--ds-space-16)">
                    <div class="ex-qhead">
                        <span class="ex-qnum" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <div class="ex-qbody">
                            <p class="ex-stem" style="font-size: var(--ds-text-body-md-size)">Giám sát thi</p>
                            <p class="ex-hint">
                                Hệ thống ghi nhận việc rời tab, ẩn cửa sổ và thoát toàn màn hình.
                                @if($exam->require_fullscreen) Bài thi yêu cầu chế độ toàn màn hình. @endif
                                @if($exam->auto_submit_on_leave) Tự nộp nếu rời tab quá giới hạn. @endif
                                @if($exam->max_blur_events) Tối đa {{ $exam->max_blur_events }} sự kiện rời tab. @endif
                            </p>
                            <div class="ex-exam-meta">
                                <span class="ex-chip">Sự kiện: <b id="proctor-count">0</b></span>
                                <span class="ex-chip">Blur: <b id="blur-count">0</b></span>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            @if($exam->require_fullscreen)
                <div id="fs-gate" class="ex-card" style="text-align:center; margin-bottom: var(--ds-space-16)">
                    <p class="ex-eyebrow" style="justify-content:center"><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> Bắt buộc toàn màn hình</p>
                    <p class="ex-lead" style="margin-inline:auto">Bấm nút bên dưới để bắt đầu. Không dùng webcam hay chia sẻ màn hình.</p>
                    <button type="button" id="btn-enter-fs" class="ex-btn ex-btn-primary ex-btn-lg mt-4">
                        Vào fullscreen &amp; làm bài
                    </button>
                </div>
            @endif

            <form id="exam-form" method="POST"
                  action="{{ route('lms.learn.exams.submit', [$course, $exam, $attempt]) }}"
                  class="{{ $exam->require_fullscreen ? 'is-hidden' : '' }}">
                @csrf
                <input type="hidden" name="proctor_events" id="proctor_events" value="[]">

                <div class="ex-grid">
                    <div class="ex-stack">
                        @foreach($ordered as $i => $q)
                            @php
                                $stemHtml = nl2br(e($q->stem));
                                $stemHtml = preg_replace('/\[(\d+)\]/u', '<span class="ex-blank">[$1]</span>', $stemHtml);
                                $blanks = in_array($q->type, ['fill_select', 'fill_blank', 'drag_drop'], true) ? $q->fillBlankNumbers() : [];
                            @endphp

                            <article class="ex-card" id="exam-q-{{ $i + 1 }}" data-question-id="{{ $q->id }}"
                                     style="scroll-margin-top: 96px">
                                <div class="ex-qhead">
                                    <span class="ex-qnum" aria-hidden="true">{{ $i + 1 }}</span>
                                    <div class="ex-qbody">
                                        <p class="ex-stem">{!! $stemHtml !!}</p>
                                        <p class="ex-points">{{ $q->points }} điểm · {{ $q->typeLabel() }}</p>
                                    </div>
                                </div>

                                <div class="ex-answers">
                                    @if($q->type === 'mcq')
                                        <div class="ex-options">
                                            @foreach(($q->display_options ?? []) as $opt)
                                                <label class="ex-opt">
                                                    <input type="radio" name="answers[{{ $q->id }}]" value="{{ $opt['key'] }}">
                                                    <span class="ex-opt-mark" aria-hidden="true"></span>
                                                    <span class="ex-opt-key">{{ chr(65 + (int) $opt['key']) }}</span>
                                                    <span class="ex-opt-text">{{ $opt['text'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($q->type === 'mcq_multi')
                                        <p class="ex-hint" style="margin-bottom: var(--ds-space-8)">Chọn tất cả đáp án đúng.</p>
                                        <div class="ex-options">
                                            @foreach(($q->display_options ?? []) as $opt)
                                                <label class="ex-opt" data-multi>
                                                    <input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $opt['key'] }}">
                                                    <span class="ex-opt-mark" aria-hidden="true"></span>
                                                    <span class="ex-opt-key">{{ chr(65 + (int) $opt['key']) }}</span>
                                                    <span class="ex-opt-text">{{ $opt['text'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($q->type === 'true_false')
                                        <div class="ex-options">
                                            <label class="ex-opt">
                                                <input type="radio" name="answers[{{ $q->id }}]" value="true">
                                                <span class="ex-opt-mark" aria-hidden="true"></span>
                                                <span class="ex-opt-text">Đúng</span>
                                            </label>
                                            <label class="ex-opt">
                                                <input type="radio" name="answers[{{ $q->id }}]" value="false">
                                                <span class="ex-opt-mark" aria-hidden="true"></span>
                                                <span class="ex-opt-text">Sai</span>
                                            </label>
                                        </div>
                                    @elseif($q->type === 'fill_select')
                                        <div class="ex-fields">
                                            @foreach($blanks as $blank)
                                                <label class="ex-field">
                                                    <span class="ex-field-label">Chỗ trống [{{ $blank }}]</span>
                                                    <select name="answers[{{ $q->id }}][{{ $blank }}]" required class="ex-select">
                                                        <option value="">Chọn đáp án…</option>
                                                        @foreach(($q->display_options ?? []) as $opt)
                                                            <option value="{{ $opt['key'] }}">{{ $opt['text'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($q->type === 'fill_blank')
                                        <div class="ex-fields">
                                            @foreach($blanks as $blank)
                                                <label class="ex-field">
                                                    <span class="ex-field-label">Chỗ trống [{{ $blank }}]</span>
                                                    <input type="text" name="answers[{{ $q->id }}][{{ $blank }}]" required
                                                           autocomplete="off" class="ex-input" placeholder="Nhập đáp án…">
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($q->type === 'drag_drop')
                                        <p class="ex-hint" style="margin-bottom: var(--ds-space-8)">Kéo đáp án vào chỗ trống, hoặc chọn trong ô.</p>
                                        <div class="ex-drag" aria-label="Đáp án kéo thả">
                                            @foreach(($q->display_options ?? []) as $opt)
                                                <button type="button" draggable="true" data-drag-option data-key="{{ $opt['key'] }}" class="ex-drag-chip">
                                                    {{ $opt['text'] }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <div class="ex-fields" style="margin-top: var(--ds-space-12)">
                                            @foreach($blanks as $blank)
                                                <label class="ex-field" data-drop-blank>
                                                    <span class="ex-field-label">Chỗ trống [{{ $blank }}]</span>
                                                    <select name="answers[{{ $q->id }}][{{ $blank }}]" required class="ex-select">
                                                        <option value="">Thả hoặc chọn đáp án…</option>
                                                        @foreach(($q->display_options ?? []) as $opt)
                                                            <option value="{{ $opt['key'] }}">{{ $opt['text'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                            @endforeach
                                        </div>
                                    @else
                                        <input type="text" name="answers[{{ $q->id }}]" class="ex-input" style="width:100%"
                                               placeholder="Nhập đáp án…" autocomplete="off">
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <aside class="ex-nav" aria-label="Danh sách câu hỏi">
                        <div class="ex-nav-head">
                            <span class="ex-nav-label">Câu hỏi</span>
                            <span class="ex-nav-count"><span data-nav-count>0</span>/{{ $total }}</span>
                        </div>
                        <div class="ex-progress"><div class="ex-progress-fill"></div></div>
                        <div class="ex-nav-grid">
                            @foreach($ordered as $i => $q)
                                <button type="button" class="ex-nav-item" data-nav-question="{{ $q->id }}"
                                        data-nav-target="exam-q-{{ $i + 1 }}" aria-label="Câu {{ $i + 1 }}">
                                    {{ $i + 1 }}
                                </button>
                            @endforeach
                        </div>
                        <div class="ex-nav-legend">
                            <span><i class="is-done"></i> Đã làm</span>
                            <span><i class="is-open"></i> Chưa làm</span>
                        </div>
                    </aside>
                </div>
            </form>
        </div>

        <div class="ex-actionbar">
            <div class="ex-actionbar-inner">
                <p class="ex-actionbar-text">Đã làm <strong id="exam-progress-text">0/{{ $total }}</strong> câu</p>
                <button type="button" id="btn-submit-exam" class="ex-btn ex-btn-danger ex-btn-lg">
                    Nộp bài <i class="bi bi-send" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        {{-- Bảng điều hướng cho điện thoại --}}
        <div class="ex-nav-sheet" id="ex-nav-sheet" data-open="0" role="dialog" aria-modal="true" aria-label="Danh sách câu hỏi">
            <div class="ex-nav-sheet-scrim" data-close-nav></div>
            <div class="ex-nav-sheet-panel" tabindex="-1">
                <div class="ex-nav-sheet-head">
                    <span class="ex-nav-label">Danh sách câu hỏi</span>
                    <button type="button" class="ex-btn" data-close-nav aria-label="Đóng">Đóng</button>
                </div>
                <div class="ex-progress"><div class="ex-progress-fill"></div></div>
                <div class="ex-nav-grid">
                    @foreach($ordered as $i => $q)
                        <button type="button" class="ex-nav-item" data-nav-question="{{ $q->id }}"
                                data-nav-target="exam-q-{{ $i + 1 }}" aria-label="Câu {{ $i + 1 }}">
                            {{ $i + 1 }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Xác nhận nộp bài: sheet trượt lên, không dùng confirm mặc định --}}
        <div class="ex-sheet" id="exam-submit-confirm" data-open="0" role="dialog" aria-modal="true" aria-labelledby="exam-submit-title">
            <div class="ex-sheet-scrim" data-close-sheet></div>
            <div class="ex-sheet-panel" tabindex="-1">
                <span class="ex-sheet-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
                <h2 class="ex-sheet-title" id="exam-submit-title">Nộp bài thi?</h2>
                <p class="ex-sheet-copy">Bạn không thể sửa đáp án sau khi nộp. Kiểm tra kỹ trước khi xác nhận.</p>
                <div class="ex-sheet-actions">
                    <button type="button" id="btn-cancel-submit-exam" class="ex-btn" data-close-sheet>Hủy</button>
                    <button type="button" id="btn-confirm-submit-exam" class="ex-btn ex-btn-danger">Nộp bài</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/lms-exam.js') }}" defer></script>
@endpush
