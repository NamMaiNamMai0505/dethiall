<div class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-lg font-bold text-slate-900">{{ $title }}</h2>
            <p class="text-sm text-slate-500">Ngày {{ \Carbon\Carbon::parse($dateString)->format('d/m/Y') }}</p>
        </div>
        <form method="POST" action="{{ route('daily-work.store') }}" class="grid gap-2 lg:grid-cols-12">
            @csrf
            <input type="hidden" name="work_date" value="{{ $dateString }}">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="time" name="start_time" class="px-3 py-2 text-sm lg:col-span-2" aria-label="Giờ bắt đầu">
            <input type="time" name="end_time" class="px-3 py-2 text-sm lg:col-span-2" aria-label="Giờ kết thúc">
            <input type="text" name="task" required placeholder="Công việc" class="px-3 py-2 text-sm lg:col-span-4">
            <input type="text" name="commander" placeholder="Người chủ trì" class="px-3 py-2 text-sm lg:col-span-2">
            <button class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-3 py-2 text-sm font-bold text-white hover:bg-blue-800 lg:col-span-2">
                <i class="bi bi-plus-lg mr-2"></i>Thêm
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="work-table min-w-[980px] w-full text-left text-sm">
            <thead>
                <tr>
                    <th class="w-20">STT</th>
                    <th class="w-36">Thời gian</th>
                    <th>Công việc</th>
                    <th class="w-52">Người chủ trì</th>
                    <th class="w-48">Kết quả</th>
                    <th class="w-56">Ghi chú</th>
                    <th class="w-36 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    @php($formId = 'entry-form-'.$entry->id)
                    <tr>
                        <td>
                            <input form="{{ $formId }}" type="number" name="sort_order" value="{{ $entry->sort_order }}" min="0" max="999" class="w-16 px-2 py-1.5">
                        </td>
                        <td>
                            <div class="grid gap-1">
                                <input form="{{ $formId }}" type="time" name="start_time" value="{{ $entry->timeValue('start_time') }}" class="px-2 py-1.5">
                                <input form="{{ $formId }}" type="time" name="end_time" value="{{ $entry->timeValue('end_time') }}" class="px-2 py-1.5">
                            </div>
                        </td>
                        <td>
                            <textarea form="{{ $formId }}" name="task" rows="2" required class="min-w-[260px] w-full px-3 py-2">{{ $entry->task }}</textarea>
                        </td>
                        <td>
                            <input form="{{ $formId }}" type="text" name="commander" value="{{ $entry->commander }}" class="w-full px-3 py-2">
                        </td>
                        <td>
                            <select form="{{ $formId }}" name="result" class="w-full px-3 py-2">
                                <option value="">Chưa chọn</option>
                                @foreach($results as $result)
                                    <option value="{{ $result }}" @selected($entry->result === $result)>{{ $result }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <textarea form="{{ $formId }}" name="note" rows="2" class="w-full px-3 py-2">{{ $entry->note }}</textarea>
                        </td>
                        <td class="text-right">
                            <form id="{{ $formId }}" method="POST" action="{{ route('daily-work.update', $entry) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="work_date" value="{{ $dateString }}">
                                <input type="hidden" name="type" value="{{ $type }}">
                            </form>
                            <div class="flex justify-end gap-2">
                                <button form="{{ $formId }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                    <i class="bi bi-check2 mr-1"></i>Lưu
                                </button>
                                <form method="POST" action="{{ route('daily-work.destroy', $entry) }}" onsubmit="return confirm('Xóa công việc này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">
                                        <i class="bi bi-trash mr-1"></i>Xóa
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-slate-500">Chưa có công việc cho ngày này.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
