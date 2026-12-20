@extends('layouts.admin')
@section('title','Chi tiết bộ đề')
@section('page-title','Chi tiết bộ đề')
@section('content')
@include('partials.module-menu', ['module' => 'exam'])
@php($formatAnswer = static fn ($answer) => preg_replace('/\R\s*(\[[^\x5D\r\n]*(?:\x{0111}i\x{1EC3}m|diem)[^\x5D\r\n]*\])/iu', ' $1', trim((string) $answer)) ?: trim((string) $answer))
<style>
    .essay-question-content { font-family: "Times New Roman", Times, serif; font-size: 15px; line-height: 1.35; white-space: pre-wrap; }
    .essay-question-options { font-family: "Times New Roman", Times, serif; font-size: 15px; line-height: 1.35; }
</style>
<h1 class="text-2xl font-bold mb-5">{{ $exam->title }}</h1>
@if($exam->source_pdf_path && ($exam->status !== 'APPROVED' || auth()->user()->hasAnyRole(['super-admin', 'system-manager', 'manager', 'exam-manager', 'exam-office', 'testing-office'])))
<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 flex flex-wrap items-center justify-between gap-3">
    <div><p class="font-bold text-emerald-900">Bản PDF hiện tại của bộ đề import</p><p class="text-sm text-emerald-800">{{ $exam->source_original_name ?: basename($exam->source_pdf_path) }}</p></div>
    <a class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold" href="{{ route('essay-exams.source-pdf', $exam) }}" target="_blank">Mở PDF đề hiện tại</a>
</div>
@endif
@php($labels=['DRAFT'=>'Bản nháp','PENDING_DEPT'=>'Chờ khoa duyệt','PENDING_EXAM_OFFICE'=>'Chờ khảo thí duyệt','PENDING_BGH'=>'Chờ BGH duyệt','APPROVED'=>'Đã duyệt','RETURNED'=>'Trả lại'])
@foreach($exam->questions->groupBy('paper_number') as $paper=>$questions)
@php($paperStatus=$questions->first()->paper_status ?? $exam->status)
<section class="bg-white border rounded-xl overflow-hidden mb-5">
    <div class="px-5 py-3 bg-blue-50 border-b flex justify-between">
        <div><h2 class="font-bold text-lg">Đề số {{ $paper }}</h2><p class="text-sm">{{ $questions->count() }} câu · {{ number_format($questions->sum('points'),2,',','.') }} điểm</p></div>
        <span class="px-2 py-1 rounded-full bg-white text-sm">{{ $labels[$paperStatus] ?? $paperStatus }}</span>
    </div>
    <div class="p-5 space-y-4">
        @foreach($questions as $q)
        <article class="border rounded-lg p-4">
            <b>{{ $q->question_type === 'essay' ? 'Tự luận' : 'Câu '.$q->question_number.' · '.$q->typeLabel() }} ({{ $q->points }} điểm)</b> <span class="text-xs text-slate-500">Mức độ: {{ $q->difficulty ?? $exam->difficulty ?? 'Chưa xác định' }}</span>
            <div class="mt-2 essay-question-content">{{ $q->content }}</div>
            @if(is_array($q->options) && count($q->options))
            <div class="mt-2 grid md:grid-cols-2 gap-1 essay-question-options">@foreach($q->options as $key=>$option)<div><b>{{ strtoupper($key) }}.</b> {{ $option }}</div>@endforeach</div>
            @endif
            @if($q->answer)<details class="mt-3"><summary class="text-blue-600 cursor-pointer">Xem đáp án / hướng dẫn chấm</summary><div class="mt-2 p-3 bg-slate-50 rounded whitespace-pre-line">{{ $formatAnswer($q->answer) }}</div></details>@endif
        </article>
        @endforeach
    </div>
</section>
@endforeach
@if(in_array($exam->status, ['DRAFT', 'RETURNED'], true) && auth()->user()->can('essay-exams.submission.create') && ($exam->created_by_user_id === auth()->id() || auth()->user()->hasRole('super-admin')))
@php($needsTeacherSignature = app(\Modules\EssayExam\Services\EssayExamTemplateSigner::class)->supports($exam))
@php($teacherHasSignature = app(\Modules\EssayExam\Services\EssayExamTemplateSigner::class)->hasUsableSignature($exam->created_by_user_id ? \App\Models\User::find($exam->created_by_user_id) : null))
<div class="bg-amber-50 border border-amber-300 rounded-xl p-4 mt-5 flex items-center justify-between gap-4"><div><p class="font-bold text-black">Đề đang ở trạng thái bản nháp</p><p class="text-sm text-black">Kiểm tra nội dung, sau đó gửi đề đến khoa để bắt đầu quy trình duyệt.</p></div><form id="essay-submit-form" method="POST" action="{{ route('essay-exams.submit', $exam) }}">@csrf<button class="px-5 py-2 rounded-lg bg-emerald-600 text-white font-bold whitespace-nowrap">Gửi đi duyệt</button></form></div>
@if($needsTeacherSignature && ! $teacherHasSignature)
<div id="essay-teacher-signature-modal" role="dialog" aria-modal="true" aria-labelledby="essay-teacher-signature-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
        <h2 id="essay-teacher-signature-title" class="text-lg font-bold text-slate-900">Chưa có chữ ký số của giáo viên</h2>
        <p class="mt-2 text-sm text-slate-600">Giáo viên soạn đề cần lưu chữ ký số trong tài khoản trước khi gửi đề lên Khoa. Chữ ký và tên giáo viên sẽ được chèn vào file Word/PDF của bộ đề.</p>
        <div class="mt-5 flex justify-end gap-2"><button type="button" id="essay-teacher-signature-close" class="rounded-lg border px-4 py-2">Đóng</button>@if((int) $exam->created_by_user_id === (int) auth()->id())<a href="{{ route('signatures.index') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white">Đến trang Chữ ký số</a>@endif</div>
    </div>
</div>
<script>
(() => {
    const form = document.getElementById('essay-submit-form');
    const modal = document.getElementById('essay-teacher-signature-modal');
    const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
    form?.addEventListener('submit', event => { event.preventDefault(); modal.classList.remove('hidden'); modal.classList.add('flex'); });
    document.getElementById('essay-teacher-signature-close')?.addEventListener('click', close);
    modal?.addEventListener('click', event => { if (event.target === modal) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
})();
</script>
@endif
@endif
@endsection
