<section class="rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="personnel-sync-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="personnel-sync-heading" class="font-bold text-slate-900">Kiểm tra đồng bộ với tài khoản</h2>
            <p class="mt-1 text-sm text-slate-600">Đối chiếu họ tên, mã quân nhân, email, đơn vị và chức vụ. Kiểm tra không thay đổi dữ liệu.</p>
        </div>
        <form method="GET" action="{{ route('leave-management.personnel') }}">
            <input type="hidden" name="check_sync" value="1">
            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-bold text-white hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"><i class="bi bi-check2-circle mr-1" aria-hidden="true"></i>Kiểm tra đồng bộ</button>
        </form>
    </div>
    @if(request()->boolean('check_sync'))
        @php
            $items->loadMissing(['user.position', 'user.unit', 'unitRelation']);
            $syncResults = $items->map(fn ($person) => ['person' => $person] + \Modules\LeaveManagement\Support\PersonnelAccountSync::check($person));
        @endphp
        <p class="mt-4 text-sm text-slate-700" role="status">
            Đã kiểm tra {{ $syncResults->count() }} hồ sơ:
            {{ $syncResults->where('status', 'matched')->count() }} đã khớp,
            {{ $syncResults->where('status', 'different')->count() }} có thông tin lệch,
            {{ $syncResults->where('status', 'unlinked')->count() }} chưa có liên kết hợp lệ.
        </p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Kết quả kiểm tra đồng bộ hồ sơ quân nhân và tài khoản</caption>
                <thead class="bg-slate-50"><tr><th scope="col" class="p-3">Quân nhân</th><th scope="col" class="p-3">Tài khoản liên kết</th><th scope="col" class="p-3">Kết quả</th><th scope="col" class="p-3">Chi tiết đối chiếu</th></tr></thead>
                <tbody>
                    @forelse($syncResults as $result)
                        @php($person = $result['person'])
                        <tr class="border-t border-slate-200">
                            <th scope="row" class="p-3 font-medium">{{ $person->name }}<span class="block text-xs text-slate-500">{{ $person->staff_code }}</span></th>
                            <td class="p-3">{{ $person->user?->email ?: '—' }}</td>
                            <td class="p-3 font-semibold {{ $result['status'] === 'matched' ? 'text-emerald-700' : 'text-amber-800' }}">
                                {{ ['matched' => 'Đã khớp', 'different' => 'Có thông tin lệch', 'unlinked' => $person->user_id ? 'Liên kết không còn hợp lệ' : 'Chưa liên kết tài khoản'][$result['status']] }}
                            </td>
                            <td class="p-3">
                                @if($result['status'] === 'unlinked')
                                    Chọn đúng hồ sơ tại mục “Liên kết hồ sơ quân nhân hiện có” trong trang sửa tài khoản.
                                @elseif($result['status'] === 'matched')
                                    Các thông tin đã khớp với tài khoản đang hoạt động.
                                @else
                                    <ul class="space-y-2">
                                        @foreach($result['differences'] as $label => [$profileValue, $accountValue])
                                            <li><strong>{{ $label }}:</strong> hồ sơ “{{ $label === 'Đơn vị' ? ($person->unitRelation?->name ?: ($person->unit ?: 'Chưa có đơn vị')) : ($profileValue ?: 'Trống') }}”; tài khoản “{{ $label === 'Đơn vị' ? ($person->user?->unit?->name ?: 'Chưa có đơn vị') : ($accountValue ?: 'Trống') }}”.</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-3 text-slate-500">Chưa có hồ sơ quân nhân trong phạm vi quản lý.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>
