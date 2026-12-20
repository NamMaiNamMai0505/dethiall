<?php
namespace Modules\EssayExam\Models;
use Illuminate\Database\Eloquent\Model;
class EssayExamDraw extends Model
{
    protected $table = 'essay_exam_draws';
    protected $fillable = ['essay_exam_id','paper_number','question_ids','question_points','draw_code','qr_code','draw_type','class_name','exam_date','exam_time','location','drawn_by_user_id','drawn_at','printed_at'];
    protected $casts = ['question_ids'=>'array','question_points'=>'decimal:2','drawn_at'=>'datetime','printed_at'=>'datetime','exam_date'=>'date'];
    public function exam() { return $this->belongsTo(EssayExam::class, 'essay_exam_id'); }
    public function drawnBy() { return $this->belongsTo(\App\Models\User::class, 'drawn_by_user_id'); }

    /**
     * Người rút đề thấy mã thật của phiếu mình rút; người khác thấy mã đã che
     * (chỉ che khi bộ đề đã duyệt, giống quy tắc của EssayExam::listedPaperIdentifier()).
     */
    public function paperIdentifierFor(?int $viewerId): string
    {
        $exam = $this->exam;

        if (! $exam) {
            return '—';
        }

        if ($viewerId !== null && (int) $this->drawn_by_user_id === (int) $viewerId) {
            return $exam->paperCode((int) $this->paper_number);
        }

        return $exam->listedPaperIdentifier((int) $this->paper_number);
    }
}
