@php
    $module = $module ?? 'inventory';
    $menus = [
        'inventory' => [
            'title' => 'Quản lý vật tư',
            'subtitle' => 'Danh mục, kho và toàn bộ quy trình vật tư',
            'icon' => 'bi-box-seam',
            'groups' => [
                ['label' => 'Tổng quan', 'items' => [
                    ['label' => 'Tổng quan', 'route' => 'inventory.index', 'icon' => 'bi-grid-1x2'],
                    ['label' => 'Tìm kiếm', 'route' => 'inventory.search', 'icon' => 'bi-search'],
                ]],
                ['label' => 'Danh mục & kho', 'items' => [
                    ['label' => 'Tòa nhà', 'route' => 'inventory.buildings', 'icon' => 'bi-building'],
                    ['label' => 'Phòng', 'route' => 'inventory.classrooms', 'icon' => 'bi-door-open'],
                    ['label' => 'Danh mục vật tư', 'route' => 'inventory.category', 'icon' => 'bi-diagram-3'],
                    ['label' => 'Kho vật tư', 'route' => 'inventory.warehouse', 'icon' => 'bi-boxes'],
                ]],
                ['label' => 'Nghiệp vụ', 'items' => [
                    ['label' => 'Cập nhật vật tư', 'route' => 'inventory.assets', 'icon' => 'bi-pencil-square'],
                    ['label' => 'Quản lý tài sản công', 'route' => 'inventory.public-assets', 'icon' => 'bi-building-gear'],
                    ['label' => 'Đề xuất / Thanh lý', 'route' => 'inventory.proposals', 'icon' => 'bi-send'],
                    ['label' => 'Duyệt đề xuất', 'route' => 'inventory.proposals.approval', 'icon' => 'bi-check2-square'],
                    ['label' => 'Phân công sửa chữa', 'route' => 'inventory.repairs', 'icon' => 'bi-tools'],
                    ['label' => 'Điều động & thu hồi', 'route' => 'inventory.transfers', 'icon' => 'bi-arrow-left-right'],
                ]],
                ['label' => 'Nhật ký & báo cáo', 'items' => [
                    ['label' => 'Nhật ký vật tư', 'route' => 'inventory.logs', 'icon' => 'bi-clock-history'],
                    ['label' => 'Báo cáo vật tư', 'route' => 'inventory.reports', 'icon' => 'bi-bar-chart'],
                    ['label' => 'Xuất báo cáo', 'route' => 'inventory.movement-report', 'icon' => 'bi-file-earmark-arrow-down'],
                    ['label' => 'Mẫu báo cáo', 'route' => 'inventory.templates', 'icon' => 'bi-file-earmark-word'],
                ]],
            ],
        ],
        'leave' => [
            'title' => 'Quản lý phép',
            'subtitle' => 'Nhân sự, đơn phép, duyệt và báo cáo nghỉ phép',
            'icon' => 'bi-calendar2-check',
            'groups' => [
                ['label' => 'Tổng quan', 'items' => [
                    ['label' => 'Tổng quan', 'route' => 'leave-management.index', 'icon' => 'bi-grid-1x2'],
                    ['label' => 'Danh sách nhân sự', 'route' => 'leave-management.personnel', 'icon' => 'bi-people'],
                    ['label' => 'Đề xuất nghỉ phép', 'route' => 'leave-management.requests', 'icon' => 'bi-file-earmark-plus'],
                    ['label' => 'Duyệt phép', 'route' => 'leave-management.approvals', 'icon' => 'bi-check2-circle'],
                ]],
                ['label' => 'Danh mục', 'items' => [
                    ['label' => 'Đơn vị', 'route' => 'leave-management.units', 'icon' => 'bi-diagram-3'],
                    ['label' => 'Lớp', 'route' => 'leave-management.classes', 'icon' => 'bi-people-fill'],
                    ['label' => 'Quy định phép', 'route' => 'leave-management.regulations.dashboard', 'icon' => 'bi-sliders'],
                    ['label' => 'Địa phương', 'route' => 'leave-management.localities', 'icon' => 'bi-geo-alt'],
                    ['label' => 'Chức vụ', 'route' => 'leave-management.positions', 'icon' => 'bi-person-vcard'],
                ]],
                ['label' => 'Lưu trữ & quản trị', 'items' => [
                    ['label' => 'Đợt nghỉ', 'route' => 'leave-management.batches', 'icon' => 'bi-calendar3'],
                    ['label' => 'Hồ sơ phép', 'route' => 'leave-management.records', 'icon' => 'bi-archive'],
                    ['label' => 'Nhật ký xử lý', 'route' => 'leave-management.audit', 'icon' => 'bi-clock-history'],
                    ['label' => 'Cấu hình email', 'route' => 'leave-management.mail', 'icon' => 'bi-envelope'],
                ]],
                ['label' => 'Báo cáo', 'items' => [
                    ['label' => 'Báo cáo phép', 'route' => 'leave-management.reports', 'icon' => 'bi-bar-chart-line'],
                    ['label' => 'Thông báo', 'route' => 'leave-management.alerts', 'icon' => 'bi-bell'],
                    ['label' => 'Mẫu báo cáo', 'route' => 'leave-management.report-templates', 'icon' => 'bi-file-earmark-word'],
                ]],
            ],
        ],
        'exam' => [
            'title' => 'Đề thi',
            'subtitle' => 'Soạn đề, duyệt, ngân hàng đề và rút đề',
            'icon' => 'bi-journal-richtext',
            'groups' => [
                ['label' => 'Soạn & quản lý', 'items' => [
                    ['label' => 'Danh sách đề', 'route' => 'essay-exams.index', 'icon' => 'bi-list-ul'],
                    ['label' => 'Đề của tôi', 'route' => 'essay-exams.mine', 'icon' => 'bi-person-lines-fill'],
                    ['label' => 'Soạn / Import đề', 'route' => 'essay-exams.create', 'icon' => 'bi-file-earmark-plus'],
                ]],
                ['label' => 'Kiểm duyệt & ngân hàng', 'items' => [
                    ['label' => 'Duyệt đề', 'route' => 'essay-exams.approval', 'icon' => 'bi-check2-square'],
                    ['label' => 'Ngân hàng đề tự luận', 'route' => 'essay-exams.bank', 'icon' => 'bi-archive'],
                    ['label' => 'Đáp án đề tích hợp', 'route' => 'essay-exams.integrated-answers.index', 'icon' => 'bi-card-checklist'],
                    ['label' => 'Đề đã sử dụng', 'route' => 'essay-exams.used', 'icon' => 'bi-eye'],
                ]],
                ['label' => 'Tổ chức rút đề', 'items' => [
                    ['label' => 'Rút đề', 'route' => 'essay-exams.draw', 'icon' => 'bi-shuffle'],
                    ['label' => 'Biên bản rút đề', 'route' => 'essay-exams.draw.minutes', 'icon' => 'bi-file-text'],
                    ['label' => 'Tổ chức thi', 'route' => 'exam-organization.index', 'icon' => 'bi-calendar2-check'],
                ]],
            ],
        ],
        'scientific-research' => [
            'title' => 'Nghiên cứu khoa học',
            'subtitle' => 'Đề tài, thông báo, kết quả và báo cáo NCKH',
            'icon' => 'bi-flask',
            'groups' => [
                ['label' => 'Tổng quan', 'items' => [
                    ['label' => 'Tổng quan', 'route' => 'scientific-research.index', 'icon' => 'bi-grid-1x2'],
                    ['label' => 'Cổng thông tin', 'route' => 'scientific-research.portal', 'icon' => 'bi-globe'],
                    ['label' => 'Thông báo', 'route' => 'scientific-research.announcements.index', 'icon' => 'bi-megaphone'],
                ]],
                ['label' => 'Nghiệp vụ đề tài', 'items' => [
                    ['label' => 'Đăng ký đề tài', 'route' => 'scientific-research.registrations.create', 'icon' => 'bi-file-earmark-plus'],
                    ['label' => 'Quản lý đề tài', 'route' => 'scientific-research.registrations.index', 'icon' => 'bi-kanban'],
                    ['label' => 'Bổ sung & Gia hạn', 'route' => 'scientific-research.registrations.requests', 'icon' => 'bi-arrow-repeat'],
                    ['label' => 'Thẩm định đề tài', 'route' => 'scientific-research.registrations.review', 'icon' => 'bi-clipboard-check'],
                    ['label' => 'Nộp kết quả', 'route' => 'scientific-research.results.index', 'icon' => 'bi-upload'],
                ]],
                ['label' => 'Hồ sơ & theo dõi', 'items' => [
                    ['label' => 'Cán bộ NCKH', 'route' => 'scientific-research.staff.index', 'icon' => 'bi-person-vcard'],
                    ['label' => 'Kế hoạch & tiến độ', 'route' => 'scientific-research.plans.index', 'icon' => 'bi-calendar3'],
                    ['label' => 'Hội đồng', 'route' => 'scientific-research.councils.index', 'icon' => 'bi-people'],
                    ['label' => 'Kinh phí', 'route' => 'scientific-research.funding.index', 'icon' => 'bi-cash-coin'],
                    ['label' => 'Sản phẩm', 'route' => 'scientific-research.products.index', 'icon' => 'bi-award'],
                    ['label' => 'Kho dữ liệu', 'route' => 'scientific-research.repository.index', 'icon' => 'bi-database'],
                ]],
                ['label' => 'Thống kê', 'items' => [
                    ['label' => 'Báo cáo NCKH', 'route' => 'scientific-research.reports.index', 'icon' => 'bi-bar-chart'],
                    ['label' => 'Nhật ký', 'route' => 'scientific-research.audit.index', 'icon' => 'bi-clock-history'],
                ]],
            ],
        ],
    ];
    $config = $menus[$module] ?? $menus['inventory'];
    if ($module === 'exam') {
        $hiddenExamRoutes = ['essay-exams.draw.minutes', 'exam-organization.index'];
        $config['groups'] = array_map(function (array $group) use ($hiddenExamRoutes): array {
            $group['items'] = array_values(array_filter($group['items'], fn (array $item): bool => !in_array($item['route'], $hiddenExamRoutes, true)));
            return $group;
        }, $config['groups']);
    }
    $routePermissions = [
        'inventory.index' => 'inventory.access.index',
        'inventory.search' => 'inventory.search.index',
        'inventory.buildings' => 'inventory.locations.index',
        'inventory.classrooms' => 'inventory.locations.index',
        'inventory.category' => 'inventory.categories.index',
        'inventory.types' => 'inventory.categories.index',
        'inventory.materials' => 'inventory.materials.index',
        'inventory.warehouse' => 'inventory.warehouses.index',
        'inventory.assets' => 'inventory.assets.index',
        'inventory.public-assets' => 'inventory.reports.index',
        'inventory.proposals' => 'inventory.proposals.index',
        'inventory.proposals.approval' => 'inventory.proposals.approve',
        'inventory.repairs' => 'inventory.repairs.index',
        'inventory.transfers' => 'inventory.transfers.index',
        'inventory.logs' => 'inventory.logs.index',
        'inventory.reports' => 'inventory.reports.index',
        'inventory.movement-report' => 'inventory.reports.index',
        'inventory.templates' => 'inventory.templates.index',
        'leave-management.index' => 'leave-management.index',
        'leave-management.personnel' => 'leave-management.personnel.index',
        'leave-management.requests' => ['leave-management.requests.index', 'leave-management.requests.create', 'leave-management.create'],
        'leave-management.approvals' => 'leave-management.approvals.index',
        'leave-management.units' => 'leave-management.catalogs.index',
        'leave-management.classes' => 'leave-management.catalogs.index',
        'leave-management.regulations' => 'leave-management.regulations.index',
        'leave-management.regulations.dashboard' => 'leave-management.regulations.index',
        'leave-management.localities' => 'leave-management.catalogs.index',
        'leave-management.positions' => 'leave-management.catalogs.index',
        'leave-management.batches' => 'leave-management.batches.index',
        'leave-management.records' => 'leave-management.records.index',
        'leave-management.alerts' => 'leave-management.alerts.index',
        'leave-management.audit' => 'leave-management.audit.index',
        'leave-management.mail' => 'leave-management.mail.index',
        'leave-management.reports' => 'leave-management.reports.index',
        'leave-management.report-templates' => 'leave-management.reports.index',
        'essay-exams.index' => 'essay-exams.index',
        'essay-exams.mine' => 'essay-exams.mine',
        'essay-exams.create' => 'essay-exams.authoring.index',
        'essay-exams.approval' => 'essay-exams.approval.index',
        'essay-exams.integrated-answers.index' => ['essay-exams.index', 'essay-exams.mine'],
        'essay-exams.bank' => 'essay-exams.bank.index',
        'essay-exams.used' => 'essay-exams.bank.index',
        'essay-exams.draw' => 'essay-exams.draw.index',
        'exam-organization.index' => 'exam-organization.index',
        'scientific-research.index' => 'scientific-research.view',
        'scientific-research.portal' => 'scientific-research.view',
        'scientific-research.announcements.index' => 'scientific-research.announcements.view',
        'scientific-research.registrations.create' => 'scientific-research.registrations.create',
        'scientific-research.registrations.index' => 'scientific-research.registrations.view',
        'scientific-research.registrations.requests' => ['scientific-research.registrations.submit', 'scientific-research.registrations.edit'],
        'scientific-research.registrations.review' => ['scientific-research.registrations.status', 'scientific-research.registrations.unit-approve', 'scientific-research.registrations.agency-approve', 'scientific-research.registrations.return'],
        'scientific-research.results.index' => 'scientific-research.results.view',
        'scientific-research.reports.index' => 'scientific-research.reports.view',
        'scientific-research.audit.index' => 'scientific-research.audit.view',
        'scientific-research.staff.index' => 'scientific-research.staff.view',
        'scientific-research.plans.index' => ['scientific-research.plans.view', 'scientific-research.plans.index'],
        'scientific-research.councils.index' => 'scientific-research.councils.view',
        'scientific-research.funding.index' => 'scientific-research.funding.view',
        'scientific-research.products.index' => 'scientific-research.products.view',
        'scientific-research.repository.index' => 'scientific-research.repository.view',
    ];
    $config['groups'] = array_values(array_filter(array_map(function (array $group) use ($routePermissions): array {
        $group['items'] = array_values(array_filter($group['items'], function (array $item) use ($routePermissions): bool {
            $permission = null;
            foreach ($routePermissions as $route => $required) {
                if ($route === $item['route'] || (str_ends_with($route, '.') && str_starts_with($item['route'], $route))) { $permission = $required; break; }
            }
            $permissions = is_array($permission) ? $permission : [$permission];
            return $permission === null || collect($permissions)->contains(fn ($permission) => \App\Support\PermissionCheck::can(auth()->user(), $permission));
        }));
        return $group;
    }, $config['groups']), fn (array $group): bool => count($group['items']) > 0));
@endphp

<style>
    :root { --web-navy-900: #13234f; --web-navy-800: #1b326d; --web-blue-700: #29478f; --web-blue-600: #2563eb; }
    .module-menu-shell, .module-menu-shell + .space-y-5 { font-family: Inter, "Segoe UI", Arial, sans-serif; -webkit-font-smoothing: antialiased; }
    .module-menu-shell + .space-y-5 { max-width: 1440px; margin: 0 auto; }
    .module-menu-shell + .space-y-5 { color: #0f172a; }
    .module-menu-shell + .space-y-5 h1,
    .module-menu-shell + .space-y-5 h2,
    .module-menu-shell + .space-y-5 h3 { color: #0b1736; font-weight: 800; letter-spacing: -.015em; }
    .module-menu-shell + .space-y-5 label { color: #1e293b; font-weight: 700; }
    .module-menu-shell + .space-y-5 > form,
    .module-menu-shell + .space-y-5 > div > form,
    .module-menu-shell + .space-y-5 .rounded.border.bg-white { border-color: #e2e8f0; border-radius: 1rem; box-shadow: 0 10px 30px rgba(15, 23, 42, .06); }
    .module-menu-shell + .space-y-5 input:not([type=file]),
    .module-menu-shell + .space-y-5 select,
    .module-menu-shell + .space-y-5 textarea { border-color: #dbe3ef; border-radius: .7rem; transition: border-color .2s, box-shadow .2s; }
    .module-menu-shell + .space-y-5 input:focus,
    .module-menu-shell + .space-y-5 select:focus,
    .module-menu-shell + .space-y-5 textarea:focus { border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(99, 102, 241, .12); outline: 0; }
    .module-menu-shell + .space-y-5 input:not([type=file]),
    .module-menu-shell + .space-y-5 select,
    .module-menu-shell + .space-y-5 textarea { color: #172554; font-weight: 600; }
    .module-menu-shell + .space-y-5 input::placeholder,
    .module-menu-shell + .space-y-5 textarea::placeholder { color: #64748b; opacity: 1; font-weight: 500; }
    .module-menu-shell + .space-y-5 table thead { color: #172554; font-weight: 800; }
    .module-menu-shell + .space-y-5 table tbody { color: #1e293b; }
    .module-menu-shell + .space-y-5 table td { font-weight: 550; }
    .module-menu-shell + .space-y-5 p.text-slate-500,
    .module-menu-shell + .space-y-5 p.text-slate-400 { color: #475569; }
    .module-menu-shell + .space-y-5 button.bg-blue-600,
    .module-menu-shell + .space-y-5 button.bg-blue-600 { background: linear-gradient(135deg, var(--web-navy-800), var(--web-blue-600)); box-shadow: 0 6px 14px rgba(19, 35, 79, .22); }
    .module-menu-shell + .space-y-5 button.bg-blue-600:hover,
    .module-menu-shell + .space-y-5 button.bg-blue-600:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .module-menu-shell { border-color: #dbeafe; background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%); box-shadow: 0 12px 32px rgba(19, 35, 79, .10); }
    .module-menu-shell a:not([aria-current="page"]) { color: #1e3a5f !important; font-weight: 700; }
    .module-menu-shell a:not([aria-current="page"]):hover { color: #123d88 !important; }
    .module-menu-shell .text-slate-500 { color: #334155 !important; font-weight: 700; }
    .module-menu-shell .text-slate-400 { color: #475569 !important; font-weight: 700; }
    .module-menu-shell a[aria-current="page"] { color: #ffffff !important; font-weight: 800; }
    .sr-module-dropdown > summary { list-style: none; }
    .sr-module-dropdown > summary::-webkit-details-marker { display: none; }
    .sr-module-dropdown[open] .sr-module-chevron { transform: rotate(180deg); }
</style>
<section class="module-menu-shell mb-7 overflow-hidden rounded-3xl border bg-white">
    <div class="relative overflow-hidden px-6 py-6 text-white sm:px-8" style="background: linear-gradient(115deg, #13234f 0%, #1b326d 56%, #29478f 100%);">
        <div class="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div><div class="absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-blue-400/20 blur-3xl"></div>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex items-start gap-4"><span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/20 bg-white/10 text-2xl shadow-xl backdrop-blur"><i class="bi {{ $config['icon'] }}"></i></span><div><div class="mb-2 flex flex-wrap items-center gap-2"><span class="rounded-full border border-blue-300/30 bg-blue-400/15 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[.18em] text-blue-50">Workspace</span><span class="text-xs font-semibold text-blue-100">{{ count($config['groups']) }} nhóm chức năng</span></div><h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $config['title'] }}</h2><p class="mt-1 max-w-2xl text-sm font-medium text-blue-50">{{ $config['subtitle'] }}</p></div></div>
            <div class="grid grid-cols-2 gap-2 sm:flex">
                @if($module === 'scientific-research' && Route::has('dashboard') && \App\Support\PermissionCheck::can(auth()->user(), 'dashboards.index'))
                    <a href="{{ route('dashboard') }}" class="col-span-2 inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white px-4 py-2 text-sm font-extrabold text-blue-900 shadow-sm transition hover:bg-blue-50 sm:col-span-1">
                        <i class="bi bi-arrow-left"></i> Về Dashboard
                    </a>
                @endif
                <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur"><p class="text-[10px] uppercase tracking-wider text-blue-200">Trạng thái</p><p class="mt-1 flex items-center gap-1.5 text-sm font-bold"><span class="h-2 w-2 rounded-full bg-emerald-400"></span> Đang hoạt động</p></div><div class="rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur"><p class="text-[10px] uppercase tracking-wider text-blue-200">Truy cập</p><p class="mt-1 text-sm font-bold">Toàn hệ thống</p></div></div>
        </div>
    </div>
    @if($module === 'scientific-research')
        @php
            $currentMenuItem = collect($config['groups'])
                ->flatMap(fn (array $group) => $group['items'])
                ->first(fn (array $item) => request()->routeIs($item['route']));
        @endphp
        <details class="sr-module-dropdown mx-5 my-4 rounded-2xl border border-blue-100 bg-white shadow-sm">
            <summary class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 transition hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:px-5">
                <span class="flex min-w-0 items-center gap-3">
                    <i class="bi bi-list text-lg text-blue-700" aria-hidden="true"></i>
                    <span class="truncate">Chọn chức năng <span class="font-medium text-slate-500">· {{ $currentMenuItem['label'] ?? 'Nghiên cứu khoa học' }}</span></span>
                </span>
                <i class="sr-module-chevron bi bi-chevron-down shrink-0 text-blue-700 transition-transform" aria-hidden="true"></i>
            </summary>
            <nav aria-label="Chức năng nghiên cứu khoa học" class="grid max-h-[65vh] gap-4 overflow-y-auto border-t border-slate-100 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3">
                @foreach($config['groups'] as $group)
                    <div>
                        <p class="mb-2 px-2 text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $group['label'] }}</p>
                        <div class="space-y-1">
                            @foreach($group['items'] as $item)
                                @if(Route::has($item['route']))
                                    @php($active = request()->routeIs($item['route']))
                                    <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm transition {{ $active ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-700' }}">
                                        <i class="bi {{ $item['icon'] }} w-4 shrink-0" aria-hidden="true"></i>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
        </details>
    @else
    <div class="grid gap-5 p-5 md:grid-cols-2 xl:grid-cols-4">
        @foreach($config['groups'] as $group)
            <div class="rounded-2xl border border-slate-100 bg-white p-3 shadow-sm"><p class="mb-2 px-2 text-[10px] font-extrabold uppercase tracking-[.16em] text-slate-400">{{ $group['label'] }}</p><div class="space-y-1">@foreach($group['items'] as $item) @if(Route::has($item['route'])) @php($active = request()->routeIs($item['route']) || ($item['route'] === 'essay-exams.index' && request()->routeIs('essay-exams.show'))) <a href="{{ route($item['route']) }}" aria-current="{{ $active ? 'page' : 'false' }}" class="group flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm transition {{ $active ? 'bg-blue-600 font-bold text-white shadow-md shadow-blue-100' : 'text-slate-600 hover:bg-blue-50 hover:text-blue-700' }}"><span class="flex items-center gap-2.5"><i class="bi {{ $item['icon'] }} w-4"></i><span>{{ $item['label'] }}</span></span><i class="bi bi-arrow-up-right text-xs opacity-0 transition group-hover:opacity-100 {{ $active ? 'opacity-100' : '' }}"></i></a> @endif @endforeach</div></div>
        @endforeach
    </div>
    @endif
</section>
