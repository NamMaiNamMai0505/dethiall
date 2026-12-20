<?php

namespace Modules\EssayExam\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Class\Models\ClassModel;
use Modules\Subject\Models\Subject;

class EssayExam extends Model
{
    protected $table = 'essay_exams';

    protected $fillable = ['code', 'title', 'subject_id', 'class_id', 'status', 'duration_minutes', 'note', 'return_note', 'created_by_user_id', 'created_by_username', 'created_by_display_name', 'approved_by_user_id', 'approved_at', 'approval_qr', 'source_document_path', 'source_pdf_path', 'source_original_name', 'locked', 'academic_year', 'semester', 'difficulty', 'exam_type'];

    protected $casts = ['approved_at' => 'datetime', 'locked' => 'boolean'];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function questions()
    {
        return $this->hasMany(EssayExamQuestion::class)->orderBy('question_number');
    }

    public function logs()
    {
        return $this->hasMany(EssayExamWorkflowLog::class)->latest();
    }

    public function draws()
    {
        return $this->hasMany(EssayExamDraw::class, 'essay_exam_id');
    }

    public function paperCode(int $paperNumber): string
    {
        return $this->code.'D'.str_pad((string) $paperNumber, 2, '0', STR_PAD_LEFT);
    }

    public function listedPaperIdentifier(int $paperNumber, bool $numberOnly = false): string
    {
        if ($this->status !== 'APPROVED') {
            return $numberOnly ? (string) $paperNumber : $this->paperCode($paperNumber);
        }

        return substr($this->paperDigest($paperNumber, $numberOnly), 0, 9).'....';
    }

    private function paperDigest(int $paperNumber, bool $numberOnly = false): string
    {
        return hash_hmac('sha256', ($numberOnly ? 'paper-number|' : 'paper-code|').$this->id.'|'.$this->paperCode($paperNumber), (string) config('app.key'));
    }

    public function paperQrPayload(int $paperNumber): string
    {
        return json_encode([
            'ma_de' => $this->status === 'APPROVED' ? $this->paperDigest($paperNumber) : $this->paperCode($paperNumber),
            'mon' => $this->subject?->name,
            'nam_hoc' => $this->academic_year,
            'hoc_ky' => $this->semester,
            'dang_de' => $this->exam_type,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function getStatusLabelAttribute(): string
    {
        return ['DRAFT' => 'Bản nháp', 'PENDING_DEPT' => 'Chờ duyệt khoa', 'PENDING_EXAM_OFFICE' => 'Chờ phòng đào tạo', 'PENDING_BGH' => 'Chờ BGH', 'APPROVED' => 'Đã duyệt', 'RETURNED' => 'Trả lại', 'REJECTED' => 'Từ chối'][$this->status] ?? $this->status;
    }
}
