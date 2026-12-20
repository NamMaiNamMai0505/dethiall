<?php

namespace Modules\ExamOrganization\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Class\Models\ClassModel;
use Modules\Classroom\Models\Classroom;
use Modules\DatabaseManagement\Models\DatabaseManagementAudit;
use Modules\EssayExam\Models\EssayExamDraw;
use Modules\ExamOrganization\Models\ExamOrganizationAction;
use Modules\ExamOrganization\Models\ExamOrganizationCandidate;
use Modules\ExamOrganization\Models\ExamOrganizationLog;
use Modules\ExamOrganization\Models\ExamOrganizationPlan;
use Modules\Instructor\Models\Instructor;
use Modules\Specialization\Models\Specialization;
use Modules\Specialization\Models\TrainingSystem;
use Modules\StandardHours\Models\ConversionCategory;
use Modules\Subject\Models\Subject;

class ExamOrganizationController extends Controller
{
    public function index(Request $r)
    {
        $section = $r->string('section')->toString() ?: 'planning';
        $plans = ExamOrganizationPlan::with(['subject', 'class.specialization.trainingSystem', 'trainingSystem', 'specialization', 'proctors.instructor', 'proctors.conversionCategory', 'graders.instructor', 'graders.conversionCategory'])->latest()->paginate(20)->withQueryString();
        $allPlans = ExamOrganizationPlan::with(['subject', 'class.specialization.trainingSystem', 'trainingSystem', 'specialization'])->latest()->get();
        $actionsQuery = ExamOrganizationAction::with(['plan.subject', 'plan.class', 'instructor'])->latest();
        if ($r->filled('plan_id')) {
            $actionsQuery->where('plan_id', $r->integer('plan_id'))->whereNotNull('instructor_id');
        } else {
            $actionsQuery->whereRaw('1 = 0');
        }
        $actions = $actionsQuery->get();
        $instructors = Instructor::active()->orderBy('name')->get();
        $trainingSystems = TrainingSystem::active()->orderBy('sort_order')->orderBy('name')->get();
        $specializations = Specialization::active()->with('trainingSystem')->orderBy('name')->get();
        $subjects = Subject::active()->with('specialization.trainingSystem')->orderBy('name')->get();
        $classes = ClassModel::where('is_active', true)->with('specialization.trainingSystem')->orderBy('name')->get();
        $examSpecializationOptions = $specializations->map(fn ($item) => [
            'value' => (string) $item->id,
            'training_system_id' => (string) $item->training_system_id,
            'text' => $item->selection_label,
            'has_class' => $classes->where('specialization_id', $item->id)->isNotEmpty(),
            'has_subject' => $subjects->where('specialization_id', $item->id)->isNotEmpty(),
        ])->values();
        $examClassOptions = $classes->map(fn ($item) => [
            'value' => (string) $item->id,
            'specialization_id' => (string) $item->specialization_id,
            'text' => trim(($item->code ? $item->code.' — ' : '').$item->name),
        ])->values();
        $examSubjectOptions = $subjects->map(fn ($item) => [
            'value' => (string) $item->id,
            'specialization_id' => (string) $item->specialization_id,
            'text' => trim(($item->code ? $item->code.' — ' : '').$item->name),
        ])->values();
        $conversionCategories = ConversionCategory::active()->orderBy('name')->get();
        $gradingCategories = $conversionCategories->filter(fn ($category) => $category->unit === 'Bài' && $category->conversion_method === ConversionCategory::METHOD_COEFFICIENT && str_contains(mb_strtolower($category->name), 'chấm'))->values();
        $classrooms = Classroom::where('status', true)->orderBy('name')->get();
        $selectedPlanId = $r->integer('plan_id') ?: null;
        $selectedPlan = $selectedPlanId ? ExamOrganizationPlan::with(['class.specialization.trainingSystem', 'subject', 'trainingSystem', 'specialization', 'proctors.instructor', 'proctors.conversionCategory', 'graders.instructor', 'graders.conversionCategory'])->find($selectedPlanId) : null;
        $totalPaperCount = $selectedPlan?->candidates()->whereNotNull('candidate_number')->where('candidate_number', '<>', '')->count() ?? 0;
        $absentPaperCount = $selectedPlan?->candidates()->whereNotNull('candidate_number')->where('candidate_number', '<>', '')->where('absent', true)->count() ?? 0;
        $actualPaperCount = $totalPaperCount - $absentPaperCount;
        $selectedLogs = $selectedPlanId ? ExamOrganizationLog::where('plan_id', $selectedPlanId)->latest()->get() : collect();
        $selectedPlanDraws = $selectedPlan ? $this->drawsForPlan($selectedPlan) : collect();
        $selectedPlanDrawsByType = $selectedPlanDraws->keyBy('draw_type');
        $packetLogs = $selectedPlanId ? ExamOrganizationLog::where('plan_id', $selectedPlanId)->where('process_type', 'PACKET')->latest()->get() : collect();
        $packetCandidateCounts = $selectedPlanId ? ExamOrganizationCandidate::where('plan_id', $selectedPlanId)->where('absent', false)->whereNotNull('packet_number')->selectRaw('packet_number, COUNT(*) as total')->groupBy('packet_number')->pluck('total', 'packet_number') : collect();
        $allPacketLogs = $section === 'post_exam' ? ExamOrganizationLog::with(['plan.class', 'plan.subject'])->where('process_type', 'PACKET')->latest()->limit(200)->get() : collect();
        $allPacketCandidateCounts = $section === 'post_exam' ? ExamOrganizationCandidate::whereIn('plan_id', $allPacketLogs->pluck('plan_id')->unique())->where('absent', false)->whereNotNull('packet_number')->selectRaw('plan_id, packet_number, COUNT(*) as total')->groupBy('plan_id', 'packet_number')->get()->mapWithKeys(fn ($row) => [$row->plan_id.'|'.$row->packet_number => $row->total]) : collect();
        $allPacketCandidates = $section === 'post_exam' ? ExamOrganizationCandidate::whereIn('plan_id', $allPacketLogs->pluck('plan_id')->unique())->where('absent', false)->whereNotNull('packet_number')->orderBy('candidate_number')->get()->groupBy(fn ($candidate) => $candidate->plan_id.'|'.$candidate->packet_number) : collect();
        $preExamLogs = $section === 'pre_exam' ? ExamOrganizationLog::with(['plan.class', 'plan.subject'])->whereIn('process_type', ['CANDIDATE_NUMBER', 'ROOM_REGISTER', 'ROOM_ASSIGN'])->latest()->limit(200)->get() : collect();
        $preExamCandidates = $section === 'pre_exam' ? ExamOrganizationCandidate::whereIn('plan_id', $preExamLogs->pluck('plan_id')->unique())->orderBy('candidate_number')->get()->groupBy('plan_id') : collect();
        $allGradingLogs = $section === 'grading' ? ExamOrganizationLog::with(['plan.class', 'plan.subject'])->whereIn('process_type', ['GRADING_DIRECT', 'GRADING_ROOM', 'GRADING_PACKET'])->latest()->limit(200)->get() : collect();
        $allGradingCandidates = $section === 'grading' ? ExamOrganizationCandidate::whereIn('plan_id', $allGradingLogs->pluck('plan_id')->unique())->orderBy('candidate_number')->get()->groupBy('plan_id') : collect();
        $gradingMode = $r->string('grading_mode')->toString() ?: 'direct';
        $gradingRoom = $r->string('room_name')->toString();
        $gradingPacket = $r->string('packet_number')->toString();
        $gradingClassOptions = $selectedPlan?->class ? collect([$selectedPlan->class]) : collect();
        $gradingClassId = $selectedPlan?->class_id;
        $gradingClass = $selectedPlan?->class;
        $candidates = $selectedPlanId ? ExamOrganizationCandidate::where('plan_id', $selectedPlanId)->when($section === 'grading' && $gradingMode === 'room' && $gradingRoom !== '', fn ($q) => $q->where('room_name', $gradingRoom))->when($section === 'grading' && $gradingMode === 'packet' && $gradingPacket !== '', fn ($q) => $q->where('packet_number', $gradingPacket))->when($section === 'grading' && $gradingMode === 'direct' && $gradingClass, fn ($q) => $q->where('class_name', $gradingClass->name))->orderBy('candidate_number')->get() : collect();
        $rooms = $selectedPlanId ? ExamOrganizationCandidate::where('plan_id', $selectedPlanId)->whereNotNull('room_name')->distinct()->orderBy('room_name')->pluck('room_name') : collect();
        $packets = $selectedPlanId ? ExamOrganizationCandidate::where('plan_id', $selectedPlanId)->whereNotNull('packet_number')->distinct()->orderBy('packet_number')->pluck('packet_number') : collect();
        $registeredRooms = $selectedPlanId ? ExamOrganizationLog::where('plan_id', $selectedPlanId)->where('process_type', 'ROOM_REGISTER')->whereNotNull('method')->pluck('method')->unique()->values() : collect();

        return view('exam-organization::index', compact('plans', 'allPlans', 'actions', 'instructors', 'trainingSystems', 'specializations', 'subjects', 'classes', 'examSpecializationOptions', 'examClassOptions', 'examSubjectOptions', 'classrooms', 'conversionCategories', 'gradingCategories', 'section', 'selectedPlanId', 'selectedPlan', 'totalPaperCount', 'absentPaperCount', 'actualPaperCount', 'selectedPlanDraws', 'selectedPlanDrawsByType', 'selectedLogs', 'packetLogs', 'packetCandidateCounts', 'allPacketLogs', 'allPacketCandidateCounts', 'allPacketCandidates', 'preExamLogs', 'preExamCandidates', 'allGradingLogs', 'allGradingCandidates', 'gradingMode', 'gradingRoom', 'gradingPacket', 'gradingClassOptions', 'gradingClassId', 'gradingClass', 'candidates', 'rooms', 'packets', 'registeredRooms'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'nullable|string|max:255',
            'exam_category' => 'required|in:REGULAR,PERIODIC,FINAL_1,FINAL_2,OTHER',
            'custom_exam_name' => 'nullable|string|max:255',
            'exam_attempt' => 'required|integer|min:1|max:3',
            'training_system_id' => 'required|exists:training_systems,id',
            'specialization_id' => 'required|exists:specializations,id',
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:classes,id',
            'exam_date' => 'required|date',
            'exam_time' => 'nullable',
            'exam_form' => 'required|string|max:50',
            'exam_type' => 'required|in:TRẮC NGHIỆM,THỰC HÀNH,TỰ LUẬN',
            'note' => 'nullable|string',
        ]);
        $class = ClassModel::with('specialization')->findOrFail($d['class_id']);
        $subject = Subject::with('specialization')->findOrFail($d['subject_id']);
        abort_unless((int) $class->specialization_id === (int) $d['specialization_id'], 422, 'Lớp thi không thuộc ngành đã chọn.');
        abort_unless((int) $subject->specialization_id === (int) $d['specialization_id'], 422, 'Môn thi không thuộc ngành của lớp đã chọn.');
        abort_unless((int) ($class->specialization?->training_system_id) === (int) $d['training_system_id'], 422, 'Lớp thi không thuộc hệ đào tạo đã chọn.');
        if ($d['exam_category'] === 'OTHER') {
            abort_unless(filled($d['custom_exam_name']), 422, 'Hãy nhập tên kỳ thi khác.');
            $d['name'] = $d['custom_exam_name'];
        } else {
            $d['name'] = ['REGULAR' => 'Kiểm tra thường xuyên', 'PERIODIC' => 'Kiểm tra định kỳ', 'FINAL_1' => 'Thi kết thúc môn lần 1', 'FINAL_2' => 'Thi kết thúc môn lần 2'][$d['exam_category']];
        }
        unset($d['custom_exam_name']);
        $createdPlan = ExamOrganizationPlan::create($d + ['status' => 'PLANNED']);
        DatabaseManagementAudit::query()->create(['actor_id' => $r->user()->id, 'action' => 'exam_organization.plan_created', 'table_name' => 'exam_organization_plans', 'record_key' => (string) $createdPlan->id, 'after_values' => ['name' => $createdPlan->name, 'class_id' => $createdPlan->class_id, 'subject_id' => $createdPlan->subject_id], 'request_id' => $r->header('X-Request-Id')]);

        return back()->with('success', 'Đã lập kế hoạch thi.');
    }

    public function action(Request $r)
    {
        $d = $r->validate([
            'plan_id' => 'required|exists:exam_organization_plans,id',
            'action_type' => 'required|in:ASSIGNMENT,EXECUTION,GRADING',
            'name' => 'nullable|string|max:255',
            'instructor_ids' => 'nullable|array',
            'instructor_ids.*' => 'exists:instructors,id',
            'role' => 'nullable|in:INVIGILATOR,GRADER,REVIEWER',
            'note' => 'nullable|string',
            'proctor_count' => 'nullable|integer|min:1|max:10',
            'proctors' => 'nullable|array',
            'proctors.*.instructor_id' => 'nullable|exists:instructors,id',
            'proctors.*.conversion_category_id' => 'nullable|exists:conversion_categories,id',
            'grader_count' => 'nullable|integer|min:1|max:10',
            'graders' => 'nullable|array',
            'graders.*.instructor_id' => 'nullable|distinct|exists:instructors,id',
            'graders.*.conversion_category_id' => 'nullable|exists:conversion_categories,id',
            'graders.*.planned_papers' => 'required|integer|min:0',
        ]);
        $permission = ['ASSIGNMENT' => 'exam-organization.assignment', 'EXECUTION' => 'exam-organization.execution', 'GRADING' => 'exam-organization.grading'][$d['action_type']];
        abort_unless($r->user()->can($permission), 403, 'Bạn không có quyền thực hiện bước tổ chức thi này.');
        if ($d['action_type'] === 'ASSIGNMENT' && isset($d['proctors'])) {
            ExamOrganizationAction::where('plan_id', $d['plan_id'])->where('action_type', 'ASSIGNMENT')->where('role', 'INVIGILATOR')->delete();
            $proctorCount = (int) ($d['proctor_count'] ?? count($d['proctors']));
            foreach (array_slice($d['proctors'], 0, $proctorCount, true) as $index => $proctor) {
                if (empty($proctor['instructor_id'])) {
                    continue;
                }
                $category = ! empty($proctor['conversion_category_id']) ? ConversionCategory::find($proctor['conversion_category_id']) : null;
                ExamOrganizationAction::create([
                    'plan_id' => $d['plan_id'],
                    'action_type' => 'ASSIGNMENT',
                    'name' => 'Coi thi '.((int) $index + 1),
                    'instructor_id' => $proctor['instructor_id'],
                    'conversion_category_id' => $category?->id,
                    'converted_hours' => $category?->calculateHours(1),
                    'role' => 'INVIGILATOR',
                    'note' => trim(($d['note'] ?? '').($category ? "\nHoạt động chuyên môn: ".$category->name : '')) ?: null,
                    'status' => 'CREATED',
                ]);
            }

            return back()->with('success', 'Đã lưu phân công cán bộ coi thi.');
        }
        if ($d['action_type'] === 'ASSIGNMENT' && ($d['role'] ?? null) === 'GRADER' && isset($d['graders'])) {
            $graderCount = (int) ($d['grader_count'] ?? count($d['graders']));
            $graders = array_slice($d['graders'], 0, $graderCount, true);
            abort_unless(count($graders) === $graderCount, 422, 'Số giáo viên chấm thi chưa khớp phân công.');
            foreach ($graders as $grader) {
                abort_unless(filled($grader['instructor_id'] ?? null), 422, 'Hãy chọn đủ giáo viên chấm thi.');
                $category = ConversionCategory::active()->find($grader['conversion_category_id'] ?? null);
                abort_unless($category && $category->unit === 'Bài' && $category->conversion_method === ConversionCategory::METHOD_COEFFICIENT && str_contains(mb_strtolower($category->name), 'chấm'), 422, 'Hãy chọn danh mục chấm bài hợp lệ.');
            }
            DB::transaction(function () use ($d, $graders): void {
                ExamOrganizationAction::where('plan_id', $d['plan_id'])->where('action_type', 'ASSIGNMENT')->where('role', 'GRADER')->delete();
                foreach ($graders as $index => $grader) {
                    $category = ConversionCategory::findOrFail($grader['conversion_category_id']);
                    ExamOrganizationAction::create([
                        'plan_id' => $d['plan_id'],
                        'action_type' => 'ASSIGNMENT',
                        'name' => 'Chấm thi '.((int) $index + 1),
                        'instructor_id' => $grader['instructor_id'],
                        'conversion_category_id' => $category->id,
                        'converted_hours' => null,
                        'planned_papers' => (int) $grader['planned_papers'],
                        'role' => 'GRADER',
                        'note' => $d['note'] ?? null,
                        'status' => 'CREATED',
                    ]);
                }
            });

            return back()->with('success', 'Đã lưu phân công giáo viên chấm thi. Giờ chuẩn sẽ tính sau khi nhập SBD vắng.');
        }
        abort_unless(($d['role'] ?? null) !== 'GRADER', 422, 'Hãy chọn giáo viên và hệ số chấm bài để phân công.');
        $name = $d['name'] ?? 'Phân công giáo viên';
        foreach (($d['instructor_ids'] ?? [null]) as $id) {
            ExamOrganizationAction::create(['plan_id' => $d['plan_id'], 'action_type' => $d['action_type'], 'name' => $name, 'instructor_id' => $id, 'role' => $d['role'] ?? null, 'note' => $d['note'] ?? null, 'status' => 'CREATED']);
        }

        return back()->with('success', 'Đã lưu phân công/ghi nhận sự cố.');
    }

    public function process(Request $r)
    {
        abort_unless($r->user()->can('exam-organization.execution'), 403, 'Bạn không có quyền xử lý kỳ thi.');
        $d = $r->validate([
            'plan_id' => 'required|exists:exam_organization_plans,id',
            'class_id' => 'nullable|exists:classes,id',
            'process_type' => 'required|in:CANDIDATE_NUMBER,ROOM_REGISTER,ROOM_ASSIGN,ROOM_REGISTER_ASSIGN,ABSENT,PACKET,CIPHER,GRADING_HOURS,GRADING_DIRECT,GRADING_PACKET,GRADING_ROOM,VERIFY_VIEW,VERIFY_PRINT,DOC_PACKET,DOC_CIPHER,DOC_MINUTES,RESULT_CLASS,RESULT_GOOD,RESULT_WEAK,RESULT_STATISTICS',
            'method' => 'nullable|string|max:80',
            'desks_horizontal' => 'nullable|required_if:process_type,ROOM_ASSIGN|required_if:process_type,ROOM_REGISTER_ASSIGN|integer|min:1|max:100',
            'desks_vertical' => 'nullable|required_if:process_type,ROOM_ASSIGN|required_if:process_type,ROOM_REGISTER_ASSIGN|integer|min:1|max:100',
            'student_file' => 'nullable|file|mimes:txt,csv,tsv|max:10240',
            'from_number' => 'nullable|string|max:30',
            'to_number' => 'nullable|string|max:30',
            'room_name' => 'nullable|required_if:process_type,ROOM_REGISTER|required_if:process_type,ROOM_REGISTER_ASSIGN|exists:classrooms,name|max:100',
            'candidate_number' => 'nullable|string|max:30',
            'packet_number' => 'nullable|string|max:30',
            'packet_mode' => 'nullable|required_if:process_type,PACKET|in:SINGLE,DOUBLE',
            'single_variant' => 'nullable|required_if:packet_mode,SINGLE|in:EVEN,ODD',
            'single_total' => 'nullable|integer|min:1', 'single_packet_count' => 'nullable|integer|min:1', 'single_per_packet' => 'nullable|integer|min:1', 'single_last_packet' => 'nullable|integer|min:1',
            'even_total' => 'nullable|integer|min:1', 'even_packet_count' => 'nullable|integer|min:1', 'even_per_packet' => 'nullable|integer|min:1', 'even_last_packet' => 'nullable|integer|min:1',
            'odd_total' => 'nullable|integer|min:1', 'odd_packet_count' => 'nullable|integer|min:1', 'odd_per_packet' => 'nullable|integer|min:1', 'odd_last_packet' => 'nullable|integer|min:1',
            'double_even_source' => 'nullable|in:EVEN,ODD',
            // Number inputs arrive as strings from the browser. Validate them as
            // numeric first, then cast them explicitly when assigning ciphers.
            'cipher_from' => 'nullable|numeric|min:1', 'cipher_to' => 'nullable|numeric|gte:cipher_from',
            'score' => 'nullable|numeric|min:0|max:10',
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0|max:10',
            'grader_assignments' => 'nullable|array',
            'grader_assignments.*.mode' => 'required|in:manual,class',
            'grader_assignments.*.papers' => 'nullable|integer|min:0',
            'grader_assignments.*.class_id' => 'nullable|integer|min:1',
        ]);
        $plan = ExamOrganizationPlan::findOrFail($d['plan_id']);
        $query = $plan->candidates();
        $packetLogMethods = [];
        $assignSeats = function ($candidates, string $method, int $horizontal, int $vertical): void {
            $seatOrder = [];
            if ($method === 'VERTICAL') {
                for ($column = 0; $column < $horizontal; $column++) {
                    $rows = range(0, $vertical - 1);
                    if ($column % 2 === 1) {
                        $rows = array_reverse($rows);
                    }
                    foreach ($rows as $row) {
                        $seatOrder[] = [$row, $column];
                    }
                }
            } else {
                for ($row = 0; $row < $vertical; $row++) {
                    $columns = range(0, $horizontal - 1);
                    if ($row % 2 === 1) {
                        $columns = array_reverse($columns);
                    }
                    foreach ($columns as $column) {
                        $seatOrder[] = [$row, $column];
                    }
                }
            }
            while ($candidates->count() > count($seatOrder)) {
                $seatOrder[] = [intdiv(count($seatOrder), max(1, $horizontal)), count($seatOrder) % max(1, $horizontal)];
            }
            foreach ($candidates as $index => $candidate) {
                $candidate->update(['seat_number' => (string) ($index + 1)]);
            }
        };

        if ($d['process_type'] === 'CANDIDATE_NUMBER') {
            $this->resetGradingHours($plan->id);
            $plan->candidates()->delete();
            $class = ClassModel::findOrFail($plan->class_id);
            User::query()->where('class_id', $class->id)->where('user_type', 'student')->orderBy('name')->get()->each(function ($student) use ($plan, $class): void {
                ExamOrganizationCandidate::create(['plan_id' => $plan->id, 'student_code' => $student->code, 'student_name' => $student->name, 'class_name' => $class->name]);
            });
        }

        if ($d['process_type'] === 'CANDIDATE_NUMBER') {
            $candidates = $query->get();
            $method = $d['method'] ?? 'NAME_ASC';
            $candidates = match ($method) {
                'CLASS_ASC' => $candidates->sortBy(fn ($c) => ($c->class_name ?? '').'|'.$c->student_name)->values(),
                'RANDOM' => $candidates->shuffle()->values(),
                default => $candidates->sortBy(fn ($c) => $this->nameSortKey($c->student_name))->values(),
            };
            foreach ($candidates as $i => $candidate) {
                $candidate->update(['candidate_number' => str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)]);
            }
        } elseif ($d['process_type'] === 'ROOM_ASSIGN') {
            $registeredRooms = ExamOrganizationLog::where('plan_id', $plan->id)->where('process_type', 'ROOM_REGISTER')->pluck('method')->all();
            abort_unless(in_array($d['room_name'] ?? '', $registeredRooms, true), 422, 'Phòng thi chưa được đăng ký cho kế hoạch này.');
            $candidates = $query->orderBy('candidate_number')->get();
            $assignSeats($candidates, $d['method'] ?? 'HORIZONTAL', (int) $d['desks_horizontal'], (int) $d['desks_vertical']);
            $candidates->each(fn ($candidate) => $candidate->update(['room_name' => $d['room_name'] ?: 'Phòng 01']));
        } elseif ($d['process_type'] === 'ROOM_REGISTER') {
            abort_unless(filled($d['room_name'] ?? null), 422, 'Hãy nhập phòng thi cần đăng ký.');
        } elseif ($d['process_type'] === 'ROOM_REGISTER_ASSIGN') {
            abort_unless(filled($d['room_name'] ?? null), 422, 'Hãy chọn phòng thi.');
            $candidates = $query->orderBy('candidate_number')->get();
            $assignSeats($candidates, $d['method'] ?? 'HORIZONTAL', (int) $d['desks_horizontal'], (int) $d['desks_vertical']);
            $candidates->each(fn ($candidate) => $candidate->update(['room_name' => $d['room_name']]));
        } elseif ($d['process_type'] === 'ABSENT') {
            $candidate = $query->where('candidate_number', $d['from_number'] ?? '')->first();
            abort_unless($candidate, 422, 'Không tìm thấy SBD trong kế hoạch thi này.');
            $candidate->update(['absent' => true, 'packet_number' => null, 'grader_action_id' => null]);
            $this->resetGradingHours($plan->id);
        } elseif ($d['process_type'] === 'GRADING_HOURS') {
            DB::transaction(function () use ($plan, $d): void {
                $totalPapers = $plan->candidates()->whereNotNull('candidate_number')->where('candidate_number', '<>', '')->count();
                abort_unless($totalPapers > 0, 422, 'Hãy đánh SBD trước khi tính giờ chấm thi.');
                $absentPapers = $plan->candidates()->whereNotNull('candidate_number')->where('candidate_number', '<>', '')->where('absent', true)->count();
                $actualPapers = $totalPapers - $absentPapers;
                $graders = $plan->graders()->with('conversionCategory')->lockForUpdate()->get();
                abort_unless($graders->isNotEmpty(), 422, 'Hãy phân công giáo viên chấm thi trước.');
                foreach ($graders as $grader) {
                    abort_unless($grader->conversionCategory?->is_active && $grader->conversionCategory->unit === 'Bài' && $grader->conversionCategory->conversion_method === ConversionCategory::METHOD_COEFFICIENT, 422, 'Danh mục hệ số chấm bài không còn hợp lệ.');
                }
                $assignments = collect($d['grader_assignments'] ?? []);
                abort_unless($assignments->count() === $graders->count(), 422, 'Hãy nhập số bài cho từng giáo viên chấm thi.');
                $paperCounts = [];
                foreach ($graders as $grader) {
                    $assignment = $assignments->get($grader->id);
                    abort_unless(is_array($assignment), 422, 'Giáo viên chấm thi không thuộc kế hoạch này.');
                    if ($assignment['mode'] === 'class') {
                        abort_unless($plan->class_id && (int) ($assignment['class_id'] ?? 0) === (int) $plan->class_id, 422, 'Lớp được chọn không thuộc kế hoạch thi này.');
                        $papers = $actualPapers;
                    } else {
                        abort_unless(isset($assignment['papers']), 422, 'Hãy nhập số bài giao cho giáo viên.');
                        $papers = (int) $assignment['papers'];
                    }
                    $paperCounts[$grader->id] = $papers;
                }
                abort_unless(array_sum($paperCounts) === $actualPapers, 422, 'Tổng số bài giao cho giáo viên phải bằng số SBD có mặt của lớp.');
                $plan->candidates()->update(['grader_action_id' => null]);
                foreach ($graders as $grader) {
                    $papers = $paperCounts[$grader->id];
                    $grader->update([
                        'graded_papers' => $papers,
                        'converted_hours' => $grader->conversionCategory->calculateHours($papers),
                    ]);
                }
            });
        } elseif ($d['process_type'] === 'CIPHER') {
            $from = (int) ($d['from_number'] ?? 1);
            $to = (int) ($d['to_number'] ?? $from);
            abort_unless($to >= $from, 422, 'Khoảng số phách không hợp lệ.');
            foreach ($query->inRandomOrder()->get() as $i => $candidate) {
                $candidate->update(['cipher_number' => (string) ($from + ($i % ($to - $from + 1)))]);
            }
        } elseif ($d['process_type'] === 'PACKET') {
            $allCandidates = $plan->candidates()->whereNotNull('candidate_number')->where('absent', false)->orderBy('candidate_number')->get();
            abort_unless($allCandidates->isNotEmpty(), 422, 'Không có bài thi thực tế để dồn túi.');
            $drawsByType = $this->drawsForPlan($plan)->keyBy('draw_type');
            $requiredDrawTypes = ($d['packet_mode'] ?? null) === 'SINGLE'
                ? [$d['single_variant']]
                : ['EVEN', 'ODD'];
            $missingDraws = collect($requiredDrawTypes)
                ->filter(fn ($type) => ! $drawsByType->has($type))
                ->map(fn ($type) => $type === 'EVEN' ? 'đề chẵn' : 'đề lẻ')
                ->values();
            abort_if($missingDraws->isNotEmpty(), 422, 'Chưa bốc '.$missingDraws->implode(', ').' từ ngân hàng đề cho đúng lớp, môn và ngày thi của kế hoạch này.');
            $packetCandidateMap = [];
            $assignPacketGroup = function ($group, string $label, int $total, int $packetCount, int $perPacket, int $lastPacket, ?EssayExamDraw $draw = null) use (&$packetLogMethods, &$packetCandidateMap): void {
                abort_unless($total <= $group->count(), 422, 'Số bài thi khai báo vượt quá số học viên của nhóm.');
                abort_unless($packetCount === (int) ceil($total / $perPacket), 422, 'Số túi hoặc số bài mỗi túi không khớp với tổng số bài thi.');
                abort_unless($lastPacket === ($total - ($packetCount - 1) * $perPacket), 422, 'Số bài thi trong túi cuối cùng không khớp.');
                $group = $group->take($total)->values();
                for ($packet = 0; $packet < $packetCount; $packet++) {
                    $items = $group->slice($packet * $perPacket, $packet === $packetCount - 1 ? $lastPacket : $perPacket);
                    $drawLabel = $draw ? ' · '.$draw->draw_code : '';
                    $packetName = 'Túi '.str_pad((string) ($packet + 1), 2, '0', STR_PAD_LEFT).' - '.$label.$drawLabel;
                    foreach ($items as $candidate) {
                        $packetCandidateMap[$candidate->id] = $packetName;
                    }
                    $packetLogMethods[] = $packetName;
                }
            };
            if (($d['packet_mode'] ?? null) === 'SINGLE') {
                $variant = $d['single_variant'];
                $group = $allCandidates;
                $assignPacketGroup($group, $variant === 'EVEN' ? 'Đề chẵn' : 'Đề lẻ', $group->count(), 1, max(1, $group->count()), $group->count(), $drawsByType->get($variant));
            } elseif (($d['packet_mode'] ?? null) === 'DOUBLE') {
                $evenSource = $d['double_even_source'] ?? 'EVEN';
                $oddSource = $evenSource === 'EVEN' ? 'ODD' : 'EVEN';
                $evenGroup = $allCandidates->filter(fn ($candidate) => ((int) $candidate->candidate_number % 2 === ($evenSource === 'EVEN' ? 0 : 1)))->values();
                $oddGroup = $allCandidates->filter(fn ($candidate) => ((int) $candidate->candidate_number % 2 === ($oddSource === 'EVEN' ? 0 : 1)))->values();
                if ($evenGroup->isNotEmpty()) {
                    $assignPacketGroup($evenGroup, 'Đề chẵn', $evenGroup->count(), 1, $evenGroup->count(), $evenGroup->count(), $drawsByType->get('EVEN'));
                }
                if ($oddGroup->isNotEmpty()) {
                    $assignPacketGroup($oddGroup, 'Đề lẻ', $oddGroup->count(), 1, $oddGroup->count(), $oddGroup->count(), $drawsByType->get('ODD'));
                }
            }
            abort_unless(count($packetCandidateMap) === $allCandidates->count(), 422, 'Chưa dồn đủ bài thi thực tế vào túi.');
            if (filled($d['cipher_from'] ?? null) && filled($d['cipher_to'] ?? null)) {
                $cipherPool = range((int) $d['cipher_from'], (int) $d['cipher_to']);
                abort_unless(count($cipherPool) >= $allCandidates->count(), 422, 'Khoảng số phách không đủ cho số bài thi.');
            }
            DB::transaction(function () use ($plan, $allCandidates, $packetCandidateMap, $d): void {
                if (filled($d['cipher_from'] ?? null) && filled($d['cipher_to'] ?? null)) {
                    $cipherPool = range((int) $d['cipher_from'], (int) $d['cipher_to']);
                    foreach ($allCandidates->shuffle()->values() as $index => $candidate) {
                        $candidate->update(['cipher_number' => (string) $cipherPool[$index]]);
                    }
                }
                $plan->candidates()->update(['packet_number' => null]);
                foreach ($packetCandidateMap as $candidateId => $packetName) {
                    $plan->candidates()->whereKey($candidateId)->update(['packet_number' => $packetName]);
                }
            });
        } elseif (in_array($d['process_type'], ['GRADING_DIRECT', 'GRADING_PACKET', 'GRADING_ROOM'], true)) {
            if (isset($d['scores'])) {
                foreach ($d['scores'] as $candidateId => $score) {
                    if ($score === null || $score === '') {
                        continue;
                    }
                    $candidate = $plan->candidates()->whereKey($candidateId)->firstOrFail();
                    $candidate->update(['score' => $score, 'score_method' => $d['process_type']]);
                }
                ExamOrganizationLog::create(['plan_id' => $plan->id, 'process_type' => $d['process_type'], 'method' => 'Lưu bảng điểm', 'created_by' => $r->user()->id]);
                DatabaseManagementAudit::query()->create(['actor_id' => $r->user()->id, 'action' => 'exam_organization.process', 'table_name' => 'exam_organization_candidates', 'record_key' => (string) $plan->id, 'after_values' => ['process_type' => $d['process_type'], 'scores_saved' => count($d['scores'])], 'request_id' => $r->header('X-Request-Id')]);

                return back()->with('success', 'Đã lưu bảng điểm.');
            }
            abort_unless(filled($d['candidate_number']) && $d['score'] !== null, 422, 'Hãy nhập SBD và điểm.');
            $candidate = $query->where('candidate_number', $d['candidate_number'])->firstOrFail();
            $candidate->update(['score' => $d['score'], 'score_method' => $d['process_type']]);
        }

        $methodLabels = ['NAME_ASC' => 'Theo vần tên', 'CLASS_ASC' => 'Theo thứ tự vần lớp', 'RANDOM' => 'Hoàn toàn ngẫu nhiên', 'HORIZONTAL' => 'Theo hàng ngang', 'VERTICAL' => 'Theo hàng dọc'];
        if ($d['process_type'] === 'ROOM_REGISTER_ASSIGN') {
            ExamOrganizationLog::create(['plan_id' => $plan->id, 'process_type' => 'ROOM_REGISTER', 'method' => $d['room_name'], 'created_by' => $r->user()->id]);
            ExamOrganizationLog::create(['plan_id' => $plan->id, 'process_type' => 'ROOM_ASSIGN', 'method' => $methodLabels[$d['method'] ?? ''] ?? ($d['method'] ?? null), 'created_by' => $r->user()->id]);
        } elseif ($d['process_type'] === 'PACKET' && $packetLogMethods) {
            foreach ($packetLogMethods as $packetMethod) {
                ExamOrganizationLog::create(['plan_id' => $plan->id, 'process_type' => 'PACKET', 'method' => $packetMethod, 'created_by' => $r->user()->id]);
            }
        } else {
            $logMethod = $d['process_type'] === 'ROOM_REGISTER' ? ($d['room_name'] ?? null) : ($d['process_type'] === 'PACKET' ? ($d['packet_number'] ?? null) : ($methodLabels[$d['method'] ?? ''] ?? ($d['method'] ?? null)));
            ExamOrganizationLog::create(['plan_id' => $plan->id, 'process_type' => $d['process_type'], 'method' => $logMethod, 'from_number' => $d['from_number'] ?? null, 'to_number' => $d['to_number'] ?? null, 'file_name' => $r->file('student_file')?->getClientOriginalName(), 'created_by' => $r->user()->id]);
        }
        DatabaseManagementAudit::query()->create(['actor_id' => $r->user()->id, 'action' => 'exam_organization.process', 'table_name' => 'exam_organization_logs', 'record_key' => (string) $plan->id, 'after_values' => ['process_type' => $d['process_type'], 'method' => $d['method'] ?? null, 'packet_mode' => $d['packet_mode'] ?? null], 'request_id' => $r->header('X-Request-Id')]);
        $section = match (true) {
            in_array($d['process_type'], ['CANDIDATE_NUMBER', 'ROOM_REGISTER', 'ROOM_ASSIGN', 'ROOM_REGISTER_ASSIGN'], true) => 'pre_exam',
            in_array($d['process_type'], ['ABSENT', 'GRADING_HOURS', 'PACKET', 'CIPHER'], true) => 'post_exam',
            str_starts_with($d['process_type'], 'GRADING_') || str_starts_with($d['process_type'], 'VERIFY_') => 'grading',
            str_starts_with($d['process_type'], 'DOC_') => 'marking_docs',
            default => 'results',
        };
        $params = ['section' => $section, 'plan_id' => $plan->id];
        if ($section === 'pre_exam') {
            $params['pre_exam_mode'] = $d['process_type'];
        }
        if ($section === 'post_exam') {
            $params['post_exam_mode'] = $d['process_type'];
        }

        return redirect()->route('exam-organization.index', $params)->with('success', 'Đã thực hiện và lưu nhật ký xử lý kỳ thi.');
    }

    public function updatePlan(Request $r, ExamOrganizationPlan $plan)
    {
        abort_unless($r->user()->can('exam-organization.plan'), 403, 'Bạn không có quyền sửa kế hoạch thi.');
        $d = $r->validate([
            'name' => 'nullable|string|max:255',
            'exam_category' => 'required|in:REGULAR,PERIODIC,FINAL_1,FINAL_2,OTHER',
            'custom_exam_name' => 'nullable|string|max:255',
            'exam_attempt' => 'required|integer|min:1|max:3',
            'training_system_id' => 'required|exists:training_systems,id',
            'specialization_id' => 'required|exists:specializations,id',
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:classes,id',
            'exam_date' => 'required|date',
            'exam_time' => 'nullable',
            'exam_form' => 'required|string|max:50',
            'exam_type' => 'required|in:TRẮC NGHIỆM,THỰC HÀNH,TỰ LUẬN',
            'status' => 'nullable|string|max:30',
            'note' => 'nullable|string',
        ]);
        $class = ClassModel::with('specialization')->findOrFail($d['class_id']);
        $subject = Subject::with('specialization')->findOrFail($d['subject_id']);
        abort_unless((int) $class->specialization_id === (int) $d['specialization_id'], 422, 'Lớp thi không thuộc ngành đã chọn.');
        abort_unless((int) $subject->specialization_id === (int) $d['specialization_id'], 422, 'Môn thi không thuộc ngành của lớp đã chọn.');
        abort_unless((int) ($class->specialization?->training_system_id) === (int) $d['training_system_id'], 422, 'Lớp thi không thuộc hệ đào tạo đã chọn.');
        if ($d['exam_category'] === 'OTHER') {
            abort_unless(filled($d['custom_exam_name']), 422, 'Hãy nhập tên kỳ thi khác.');
            $d['name'] = $d['custom_exam_name'];
        } else {
            $d['name'] = ['REGULAR' => 'Kiểm tra thường xuyên', 'PERIODIC' => 'Kiểm tra định kỳ', 'FINAL_1' => 'Thi kết thúc môn lần 1', 'FINAL_2' => 'Thi kết thúc môn lần 2'][$d['exam_category']];
        }
        unset($d['custom_exam_name']);
        $plan->update($d);
        DatabaseManagementAudit::query()->create(['actor_id' => $r->user()->id, 'action' => 'exam_organization.plan_updated', 'table_name' => 'exam_organization_plans', 'record_key' => (string) $plan->id, 'after_values' => ['name' => $plan->name, 'class_id' => $plan->class_id, 'subject_id' => $plan->subject_id], 'request_id' => $r->header('X-Request-Id')]);

        return back()->with('success', 'Đã cập nhật kế hoạch thi.');
    }

    public function destroyPlan(Request $r, ExamOrganizationPlan $plan)
    {
        abort_unless($r->user()->can('exam-organization.plan'), 403, 'Bạn không có quyền xóa kế hoạch thi.');
        $id = $plan->id;
        $plan->delete();
        DatabaseManagementAudit::query()->create(['actor_id' => $r->user()->id, 'action' => 'exam_organization.plan_deleted', 'table_name' => 'exam_organization_plans', 'record_key' => (string) $id, 'after_values' => ['deleted' => true], 'request_id' => $r->header('X-Request-Id')]);

        return redirect()->route('exam-organization.index', ['section' => 'planning'])->with('success', 'Đã xóa kế hoạch thi.');
    }

    public function updateAction(Request $r, ExamOrganizationAction $action)
    {
        abort_unless($r->user()->can('exam-organization.assignment'), 403, 'Bạn không có quyền sửa phân công.');
        $d = $r->validate([
            'name' => 'required|string|max:255',
            'status' => 'nullable|string|max:30',
            'note' => 'nullable|string',
            'instructor_id' => 'nullable|exists:instructors,id',
            'conversion_category_id' => 'nullable|exists:conversion_categories,id',
            'role' => 'nullable|in:INVIGILATOR,GRADER,REVIEWER',
        ]);
        $category = ! empty($d['conversion_category_id']) ? ConversionCategory::find($d['conversion_category_id']) : null;
        $isGrader = $action->role === 'GRADER' || ($d['role'] ?? null) === 'GRADER';
        if ($isGrader && array_key_exists('conversion_category_id', $d)) {
            abort_unless($category?->is_active && $category->unit === 'Bài' && $category->conversion_method === ConversionCategory::METHOD_COEFFICIENT, 422, 'Hãy chọn danh mục hệ số chấm bài hợp lệ.');
        }
        $d['converted_hours'] = $isGrader ? null : $category?->calculateHours(1);
        if ($isGrader) {
            $d['graded_papers'] = null;
        }
        $action->update($d);
        if ($isGrader) {
            $this->resetGradingHours($action->plan_id);
        }

        return back()->with('success', 'Đã cập nhật phân công.');
    }

    public function destroyAction(Request $r, ExamOrganizationAction $action)
    {
        abort_unless($r->user()->can('exam-organization.assignment'), 403, 'Bạn không có quyền xóa phân công.');
        $wasGrader = $action->role === 'GRADER';
        $planId = $action->plan_id;
        $action->delete();
        if ($wasGrader) {
            $this->resetGradingHours($planId);
        }

        return back()->with('success', 'Đã xóa phân công.');
    }

    public function updateLog(Request $r, ExamOrganizationLog $log)
    {
        abort_unless($r->user()->can('exam-organization.execution'), 403, 'Bạn không có quyền sửa nhật ký xử lý.');
        $d = $r->validate([
            'process_type' => 'required|string|max:50',
            'method' => 'nullable|string|max:255',
            'from_number' => 'nullable|string|max:30',
            'to_number' => 'nullable|string|max:30',
            'file_name' => 'nullable|string|max:255',
        ]);
        $log->update($d);

        return back()->with('success', 'Đã cập nhật nhật ký.');
    }

    public function destroyLog(Request $r, ExamOrganizationLog $log)
    {
        $permission = 'exam-organization.execution';
        abort_unless($r->user()->can($permission), 403, 'Bạn không có quyền xóa nhật ký xử lý.');
        $snapshot = $log->only(['id', 'plan_id', 'process_type', 'method', 'from_number', 'to_number', 'file_name']);
        DB::transaction(function () use ($log, $r, $snapshot, $permission): void {
            $log->delete();
            // Xoá nhật ký là thao tác nhạy cảm: lưu lại bản ghi cũ kèm quyền đã dùng.
            DatabaseManagementAudit::query()->create([
                'actor_id' => $r->user()->id,
                'action' => 'exam_organization.log_deleted',
                'table_name' => 'exam_organization_logs',
                'record_key' => (string) $snapshot['id'],
                'before_values' => $snapshot,
                'after_values' => ['deleted' => true, 'permission' => $permission],
                'request_id' => $r->header('X-Request-Id'),
            ]);
        });

        return back()->with('success', 'Đã xóa nhật ký.');
    }

    public function updateCandidate(Request $r, ExamOrganizationCandidate $candidate)
    {
        abort_unless($r->user()->can('exam-organization.execution'), 403, 'Bạn không có quyền sửa danh sách thí sinh.');
        $d = $r->validate([
            'student_code' => 'nullable|string|max:50',
            'student_name' => 'required|string|max:255',
            'class_name' => 'nullable|string|max:255',
            'candidate_number' => 'nullable|string|max:30',
            'room_name' => 'nullable|string|max:100',
            'packet_number' => 'nullable|string|max:100',
            'seat_number' => 'nullable|string|max:30',
            'cipher_number' => 'nullable|string|max:30',
            'score' => 'nullable|numeric|min:0|max:10',
            'score_method' => 'nullable|string|max:50',
            'absent' => 'nullable|boolean',
            'status' => 'nullable|string|max:30',
        ]);
        $d['absent'] = (bool) ($d['absent'] ?? false);
        if ($d['absent']) {
            $d['packet_number'] = null;
            $d['grader_action_id'] = null;
        }
        $countChanged = $candidate->absent !== $d['absent']
            || $candidate->candidate_number !== ($d['candidate_number'] ?? null);
        $candidate->update($d);
        if ($countChanged) {
            $this->resetGradingHours($candidate->plan_id);
        }

        return back()->with('success', 'Đã cập nhật thí sinh.');
    }

    public function destroyCandidate(Request $r, ExamOrganizationCandidate $candidate)
    {
        abort_unless($r->user()->can('exam-organization.execution'), 403, 'Bạn không có quyền xóa thí sinh.');
        $planId = $candidate->plan_id;
        $candidate->delete();
        $this->resetGradingHours($planId);

        return back()->with('success', 'Đã xóa thí sinh.');
    }

    private function resetGradingHours(int $planId): void
    {
        ExamOrganizationAction::where('plan_id', $planId)->where('role', 'GRADER')
            ->update(['graded_papers' => null, 'converted_hours' => null]);
        ExamOrganizationCandidate::where('plan_id', $planId)->update(['grader_action_id' => null]);
    }

    private function nameSortKey(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return mb_strtolower(($parts ? end($parts) : '').' '.$name);
    }

    private function drawsForPlan(ExamOrganizationPlan $plan)
    {
        $examType = match ($plan->exam_type) {
            'TỰ LUẬN' => 'Tự luận',
            'TRẮC NGHIỆM' => 'Trắc nghiệm',
            default => $plan->exam_type,
        };

        return EssayExamDraw::query()
            ->with(['exam.subject'])
            ->where('class_name', $plan->class?->name)
            ->whereDate('exam_date', $plan->exam_date)
            ->whereHas('exam', fn ($q) => $q
                ->where('subject_id', $plan->subject_id)
                ->where('exam_type', $examType))
            ->latest('drawn_at')
            ->get()
            ->unique('draw_type')
            ->values();
    }
}
