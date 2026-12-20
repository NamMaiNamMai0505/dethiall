<?php

namespace Modules\DailyWork\Controllers;

use App\Http\Controllers\Controller;
use App\Support\WordExportTemplate;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\DailyWork\Models\DailyWorkEntry;

class DailyWorkController extends Controller
{
    public function index(Request $request): View
    {
        $date = $this->selectedDate($request);

        $filters = [
            'date' => $date,
            'commander' => trim((string) $request->query('commander', '')),
            'result' => trim((string) $request->query('result', '')),
            'tab' => $request->query('tab') === DailyWorkEntry::TYPE_EXTRA
                ? DailyWorkEntry::TYPE_EXTRA
                : DailyWorkEntry::TYPE_DAILY,
        ];

        $dailyEntries = $this->entryQuery($filters, DailyWorkEntry::TYPE_DAILY)->get();
        $extraEntries = $this->entryQuery($filters, DailyWorkEntry::TYPE_EXTRA)->get();

        $commanders = DailyWorkEntry::query()
            ->whereNotNull('commander')
            ->where('commander', '<>', '')
            ->distinct()
            ->orderBy('commander')
            ->pluck('commander');

        $stats = [
            'daily' => $dailyEntries->count(),
            'extra' => $extraEntries->count(),
            'done' => $dailyEntries->merge($extraEntries)->where('result', 'Đã hoàn thành')->count(),
        ];

        return view('daily-work::index', [
            'dailyEntries' => $dailyEntries,
            'extraEntries' => $extraEntries,
            'filters' => $filters,
            'commanders' => $commanders,
            'results' => DailyWorkEntry::RESULTS,
            'previousDate' => $date->copy()->subDay()->toDateString(),
            'nextDate' => $date->copy()->addDay()->toDateString(),
            'today' => now()->toDateString(),
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEditor($request);
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()?->id;

        if (! isset($data['sort_order'])) {
            $data['sort_order'] = ((int) DailyWorkEntry::where('work_date', $data['work_date'])
                ->where('type', $data['type'])
                ->max('sort_order')) + 1;
        }

        DailyWorkEntry::create($data);

        return $this->backToDate($data['work_date'], $data['type'])
            ->with('success', 'Đã thêm công việc.');
    }

    public function update(Request $request, DailyWorkEntry $entry): RedirectResponse
    {
        $this->authorizeEditor($request);
        $data = $this->validatedData($request, true);
        $entry->update($data);

        return $this->backToDate($data['work_date'], $data['type'])
            ->with('success', 'Đã cập nhật công việc.');
    }

    public function destroy(Request $request, DailyWorkEntry $entry): RedirectResponse
    {
        $this->authorizeEditor($request);
        $date = $entry->work_date?->toDateString() ?: now()->toDateString();
        $type = $entry->type;
        $entry->delete();

        return $this->backToDate($date, $type)
            ->with('success', 'Đã xóa công việc.');
    }

    public function exportWord(Request $request)
    {
        $date = $this->selectedDate($request);
        $filters = [
            'date' => $date,
            'commander' => trim((string) $request->query('commander', '')),
            'result' => trim((string) $request->query('result', '')),
        ];

        $rows = DailyWorkEntry::query()
            ->whereDate('work_date', $date->toDateString())
            ->when($filters['commander'] !== '', fn ($query) => $query->where('commander', 'like', '%'.$filters['commander'].'%'))
            ->when($filters['result'] !== '', fn ($query) => $query->where('result', $filters['result']))
            ->orderByRaw("case when type = 'daily' then 0 else 1 end")
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        $tableRows = $rows->map(fn (DailyWorkEntry $row): array => [
            $row->work_date?->format('d/m/Y') ?? '',
            $row->type === DailyWorkEntry::TYPE_DAILY ? 'Công việc hằng ngày' : 'Công việc thêm',
            $row->timeRangeLabel(),
            (string) $row->task,
            (string) $row->commander,
            (string) $row->result,
            (string) $row->note,
        ])->values()->all();

        return WordExportTemplate::download(
            'cong-viec-ngay-'.$date->format('Y-m-d').'.docx',
            ['title' => 'BẢNG THEO DÕI CÔNG VIỆC NGÀY '.$date->format('d/m/Y')],
            function ($section) use ($filters, $tableRows): void {
                if ($filters['commander'] !== '' || $filters['result'] !== '') {
                    $notes = [];
                    if ($filters['commander'] !== '') {
                        $notes[] = 'Người chủ trì: '.$filters['commander'];
                    }
                    if ($filters['result'] !== '') {
                        $notes[] = 'Kết quả: '.$filters['result'];
                    }

                    $section->addText('Bộ lọc: '.implode('; ', $notes), ['italic' => true, 'size' => 11]);
                    $section->addTextBreak(1);
                }

                WordExportTemplate::addSimpleTable(
                    $section,
                    ['Ngày', 'Nhóm', 'Thời gian', 'Công việc', 'Người chủ trì', 'Kết quả', 'Ghi chú'],
                    $tableRows,
                    [900, 1500, 1100, 3000, 1600, 1400, 2500]
                );
            },
            true
        );
    }

    private function authorizeEditor(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(['manager', 'system-manager', 'super-admin']), 403, 'Bạn không có quyền sửa khung giờ công việc.');
    }

    private function validatedData(Request $request, bool $updating = false): array
    {
        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'type' => ['required', 'in:'.DailyWorkEntry::TYPE_DAILY.','.DailyWorkEntry::TYPE_EXTRA],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'task' => ['required', 'string', 'max:500'],
            'commander' => ['nullable', 'string', 'max:255'],
            'result' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        // Cột sort_order không cho NULL: bỏ khoá khi để trống để store tự tính
        // thứ tự mặc định và update giữ nguyên giá trị cũ.
        if (array_key_exists('sort_order', $data) && $data['sort_order'] === null) {
            unset($data['sort_order']);
        }

        return $data;
    }

    private function entryQuery(array $filters, string $type)
    {
        return DailyWorkEntry::query()
            ->whereDate('work_date', $filters['date']->toDateString())
            ->where('type', $type)
            ->when($filters['commander'] !== '', fn ($query) => $query->where('commander', 'like', '%'.$filters['commander'].'%'))
            ->when($filters['result'] !== '', fn ($query) => $query->where('result', $filters['result']))
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->orderBy('id');
    }

    private function selectedDate(Request $request): Carbon
    {
        try {
            return Carbon::parse($request->query('date', now()->toDateString()))->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }

    private function backToDate(string $date, string $type): RedirectResponse
    {
        return redirect()->route('daily-work.index', [
            'date' => $date,
            'tab' => $type === DailyWorkEntry::TYPE_EXTRA ? DailyWorkEntry::TYPE_EXTRA : DailyWorkEntry::TYPE_DAILY,
        ]);
    }
}
