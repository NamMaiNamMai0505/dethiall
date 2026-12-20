@extends('layouts.admin')

@section('title', 'Khung giờ công việc')
@section('page-title', 'Khung giờ sinh hoạt và làm việc')

@push('styles')
<style>
    .work-shell input,
    .work-shell select,
    .work-shell textarea {
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        background: #fff;
        color: #0f172a;
    }

    .work-shell input:focus,
    .work-shell select:focus,
    .work-shell textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        outline: none;
    }

    .work-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        white-space: nowrap;
    }

    .work-table td,
    .work-table th {
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem;
        vertical-align: top;
    }
</style>
@endpush

@section('content')
@php
    $activeTab = $filters['tab'];
    $dateString = $filters['date']->toDateString();
    $queryBase = request()->except(['tab', 'page']);
@endphp

<div class="work-shell space-y-5">
    <div class="rounded-xl border border-blue-100 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">Ghi và xuất dữ liệu công việc</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Khung giờ sinh hoạt và làm việc trong ngày</h1>
                <p class="mt-1 text-sm text-slate-600">Theo dõi công việc, người chủ trì và kết quả theo từng ngày.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('daily-work.index', array_merge($queryBase, ['date' => $previousDate, 'tab' => $activeTab])) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i class="bi bi-chevron-left mr-2"></i>Ngày trước
                </a>
                <a href="{{ route('daily-work.index', array_merge($queryBase, ['date' => $today, 'tab' => $activeTab])) }}" class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">
                    <i class="bi bi-calendar2-check mr-2"></i>Hôm nay
                </a>
                <a href="{{ route('daily-work.index', array_merge($queryBase, ['date' => $nextDate, 'tab' => $activeTab])) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Ngày sau<i class="bi bi-chevron-right ml-2"></i>
                </a>
            </div>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Công việc hằng ngày</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['daily'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Công việc thêm</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['extra'] }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-sm text-emerald-700">Đã hoàn thành</p>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $stats['done'] }}</p>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('daily-work.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <div class="grid gap-3 md:grid-cols-4">
            <label class="text-sm font-semibold text-slate-700">
                Ngày
                <input type="date" name="date" value="{{ $dateString }}" class="mt-1 w-full px-3 py-2">
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Người chỉ huy / chủ trì
                <input list="commander-list" name="commander" value="{{ $filters['commander'] }}" placeholder="Nhập tên để lọc" class="mt-1 w-full px-3 py-2">
                <datalist id="commander-list">
                    @foreach($commanders as $commander)
                        <option value="{{ $commander }}"></option>
                    @endforeach
                </datalist>
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Kết quả
                <select name="result" class="mt-1 w-full px-3 py-2">
                    <option value="">Tất cả kết quả</option>
                    @foreach($results as $result)
                        <option value="{{ $result }}" @selected($filters['result'] === $result)>{{ $result }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2">
                <button class="inline-flex flex-1 items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-800">
                    <i class="bi bi-funnel mr-2"></i>Lọc
                </button>
                <a href="{{ route('daily-work.index', ['date' => $dateString, 'tab' => $activeTab]) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    Xóa lọc
                </a>
            </div>
        </div>
        <div class="mt-3 flex justify-end">
            <a href="{{ route('daily-work.export.word', request()->query()) }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">
                <i class="bi bi-file-earmark-word mr-2"></i>Xuất Word
            </a>
        </div>
    </form>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('daily-work.index', array_merge($queryBase, ['date' => $dateString, 'tab' => 'daily'])) }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-bold {{ $activeTab === 'daily' ? 'bg-blue-700 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
            <i class="bi bi-calendar-week mr-2"></i>Công việc hằng ngày
        </a>
        <a href="{{ route('daily-work.index', array_merge($queryBase, ['date' => $dateString, 'tab' => 'extra'])) }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-bold {{ $activeTab === 'extra' ? 'bg-blue-700 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
            <i class="bi bi-plus-square mr-2"></i>Công việc thêm
        </a>
    </div>

    @if($activeTab === 'daily')
        @include('daily-work::partials.entry-section', [
            'entries' => $dailyEntries,
            'type' => 'daily',
            'title' => 'Công việc hằng ngày',
            'dateString' => $dateString,
            'results' => $results,
            'showTime' => true,
        ])
    @else
        @include('daily-work::partials.entry-section', [
            'entries' => $extraEntries,
            'type' => 'extra',
            'title' => 'Công việc thêm',
            'dateString' => $dateString,
            'results' => $results,
            'showTime' => true,
        ])
    @endif
</div>
@endsection
