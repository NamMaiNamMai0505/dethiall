@extends('layouts.admin')
@section('title','Đề thi')
@section('page-title','Đề thi')
@section('content')
@include('partials.module-menu', ['module' => 'exam'])
@php($mine=$mine??false)
@if(auth()->user()->can('essay-exams.authoring.index'))
    <div class="flex justify-end mb-4"><a href="{{ route('essay-exams.create') }}" class="px-4 py-2 rounded-lg bg-blue-600 text-white">Soạn / Import đề</a></div>
@endif
<h1 class="text-2xl font-bold mb-5">{{ $mine?'Đề của tôi':'Danh sách đề thi' }}</h1>
@if(auth()->user()->can('essay-exams.submission.create') && $draftImports?->isNotEmpty())
@php($draftSigner = app(\Modules\EssayExam\Services\EssayExamTemplateSigner::class))
@php($teacherHasSignature = $draftSigner->hasUsableSignature(auth()->user()))
<section class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4" aria-label="Đề của tôi chưa gửi duyệt">
    <h2 class="font-bold text-amber-900">Bộ đề của bạn cần gửi duyệt</h2>
    <p class="mt-1 text-sm text-amber-900">Kiểm tra từng bộ đề, sau đó gửi lên Khoa duyệt.</p>
    <div class="mt-3 space-y-3">
        @foreach($draftImports as $draft)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-white px-4 py-3">
            <div>
                <div class="font-semibold text-slate-900">{{ $draft->code }} — {{ $draft->title }}</div>
                <div class="mt-1 text-sm text-slate-600">{{ $draft->status === 'RETURNED' ? 'Đã trả lại' : 'Bản nháp' }}@if($draft->source_original_name) · File: {{ $draft->source_original_name }}@endif · Tạo lúc: {{ $draft->created_at?->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</div>
            </div>
            <form method="POST" action="{{ route('essay-exams.submit', $draft) }}" data-draft-submit data-requires-signature="{{ $draftSigner->supports($draft) && ! $teacherHasSignature ? '1' : '0' }}" class="flex items-center gap-3">
                @csrf
                <a href="{{ route('essay-exams.show', $draft) }}" class="text-blue-700 underline">Xem đề</a>
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white">Gửi duyệt</button>
            </form>
        </div>
        @endforeach
    </div>
    @if(! $mine)<a href="{{ route('essay-exams.mine') }}" class="mt-3 inline-block font-semibold text-amber-900 underline">Xem tất cả đề của tôi</a>@endif
</section>
@if(! $teacherHasSignature)
<div id="essay-draft-signature-modal" role="dialog" aria-modal="true" aria-labelledby="essay-draft-signature-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
        <h2 id="essay-draft-signature-title" class="text-lg font-bold text-slate-900">Chưa có chữ ký số của giáo viên</h2>
        <p class="mt-2 text-sm text-slate-600">Bạn cần lưu chữ ký số trong tài khoản để gửi bộ đề lên Khoa. Hệ thống sẽ chèn chữ ký và tên của bạn vào file Word/PDF.</p>
        <div class="mt-5 flex justify-end gap-2"><button id="essay-draft-signature-close" type="button" class="rounded-lg border px-4 py-2">Đóng</button><a href="{{ route('signatures.index') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white">Đến trang Chữ ký số</a></div>
    </div>
</div>
<script>
(() => {
    const modal = document.getElementById('essay-draft-signature-modal');
    if (!modal) return;
    const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
    document.querySelectorAll('form[data-draft-submit]').forEach(form => form.addEventListener('submit', event => {
        if (form.dataset.requiresSignature !== '1') return;
        event.preventDefault(); modal.classList.remove('hidden'); modal.classList.add('flex');
    }));
    document.getElementById('essay-draft-signature-close')?.addEventListener('click', close);
    modal.addEventListener('click', event => { if (event.target === modal) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
})();
</script>
@endif
@endif
@if(session('success'))<div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-emerald-900">{{ session('success') }}</div>@endif
<form id="essay-list-filter" method="GET" action="{{ route($mine ? 'essay-exams.mine' : 'essay-exams.index') }}" data-turbo="false" class="bg-white border rounded-lg p-4 mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-5">
    <input name="search" value="{{ request('search') }}" placeholder="Tìm mã hoặc tên đề..." aria-label="Tìm mã hoặc tên đề" class="border rounded-lg px-3 py-2">
    <select name="training_system_id" id="essay-filter-system" data-native-select="1" class="border rounded-lg px-3 py-2"><option value="">Tất cả hệ đào tạo</option>@foreach($trainingSystems as $system)<option value="{{ $system->id }}" @selected(request('training_system_id') == $system->id)>{{ $system->name }}</option>@endforeach</select>
    <select name="specialization_id" id="essay-filter-specialization" data-native-select="1" class="border rounded-lg px-3 py-2"><option value="">Tất cả ngành</option>@foreach($specializations as $specialization)<option value="{{ $specialization->id }}" data-system="{{ $specialization->training_system_id }}" @selected(request('specialization_id') == $specialization->id)>{{ $specialization->selection_label }}</option>@endforeach</select>
    <select name="class_id" id="essay-filter-class" data-native-select="1" class="border rounded-lg px-3 py-2"><option value="">Tất cả lớp</option>@foreach($classes as $class)<option value="{{ $class->id }}" data-specialization="{{ $class->specialization_id }}" data-system="{{ $class->specialization?->training_system_id }}" @selected(request('class_id') == $class->id)>{{ $class->code }} - {{ $class->name }}</option>@endforeach</select>
    <a href="{{ route($mine ? 'essay-exams.mine' : 'essay-exams.index') }}" data-turbo="false" class="px-4 py-2 rounded-lg border text-center">Xóa lọc</a>
</form>
<div class="space-y-5">@if($exams->count()) @foreach($exams->groupBy(fn($e)=>(string)($e->class?->specialization_id??0).'|'.(string)($e->class_id??0)) as $group) @php($first=$group->first())<section class="bg-white border rounded-xl overflow-hidden"><div class="px-4 py-3 bg-blue-50 font-bold">Ngành: {{ $first->class?->specialization?->name ?? 'Chưa phân ngành' }} · Lớp: {{ $first->class?->name ?? 'Chưa gán lớp' }}</div><table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3 text-left">Mã đề</th><th class="p-3 text-left">Bộ đề</th><th class="p-3 text-left">Môn</th><th class="p-3">Đề số</th><th class="p-3">Câu hỏi</th><th class="p-3">Trạng thái</th><th></th></tr></thead><tbody class="divide-y">@foreach($group as $exam) @foreach($exam->questions->groupBy('paper_number') as $paper=>$questions) @php($status=$questions->first()->paper_status??$exam->status) @php($labels=['DRAFT'=>'Bản nháp','PENDING_DEPT'=>'Chờ khoa duyệt','PENDING_EXAM_OFFICE'=>'Chờ khảo thí duyệt','PENDING_BGH'=>'Chờ BGH duyệt','APPROVED'=>'Đã duyệt','RETURNED'=>'Trả lại'])<tr><td class="p-3 font-semibold">{{ $exam->listedPaperIdentifier((int) $paper) }}</td><td class="p-3">{{ $exam->title }}</td><td class="p-3">{{ $exam->subject?->name }}</td><td class="p-3 text-center font-bold">{{ $exam->listedPaperIdentifier((int) $paper, true) }}</td><td class="p-3 text-center">{{ $questions->count() }}</td><td class="p-3"><span class="px-2 py-1 rounded-full text-xs bg-slate-100">{{ $labels[$status]??$status }}</span></td><td class="p-3"><a class="text-blue-600" href="{{ route('essay-exams.show',$exam) }}?paper={{ $exam->listedPaperIdentifier((int) $paper, true) }}">Xem</a></td></tr>@endforeach @endforeach</tbody></table></section>@endforeach @else<div class="bg-white border rounded-xl p-10 text-center text-slate-500">Chưa có đề thi tự luận.</div>@endif</div>
<div class="mt-4">{{ $exams->links() }}</div>
<script>
(() => {
const essayFilterForm = document.getElementById('essay-list-filter');
if (!essayFilterForm) return;
const searchFilter = essayFilterForm.querySelector('input[name="search"]');
const systemFilter = document.getElementById('essay-filter-system');
const specializationFilter = document.getElementById('essay-filter-specialization');
const classFilter = document.getElementById('essay-filter-class');
const allSpecializations = [...specializationFilter.options].map(option => option.cloneNode(true));
const allClasses = [...classFilter.options].map(option => option.cloneNode(true));
const setOptions = (select, options) => {
    const selected = select.value;
    select.replaceChildren(...options.map(option => option.cloneNode(true)));
    select.value = options.some(option => option.value === selected) ? selected : '';
};
function refreshEssayFilters() {
    const systemId = systemFilter.value;
    setOptions(specializationFilter, allSpecializations.filter(option => !option.value || !systemId || option.dataset.system === systemId));
    const specializationId = specializationFilter.value;
    setOptions(classFilter, allClasses.filter(option => !option.value ||
        ((!systemId || option.dataset.system === systemId)
            && (!specializationId || option.dataset.specialization === specializationId))));
}
const submitEssayFilters = () => essayFilterForm.requestSubmit ? essayFilterForm.requestSubmit() : essayFilterForm.submit();
systemFilter.addEventListener('change', () => { specializationFilter.value = ''; classFilter.value = ''; refreshEssayFilters(); submitEssayFilters(); });
specializationFilter.addEventListener('change', () => { classFilter.value = ''; refreshEssayFilters(); submitEssayFilters(); });
classFilter.addEventListener('change', submitEssayFilters);
let searchTimer;
searchFilter.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(submitEssayFilters, 450);
});
refreshEssayFilters();
})();
</script>
@endsection
