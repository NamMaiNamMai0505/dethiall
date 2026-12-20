<?php

namespace Modules\ExamOrganization\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Class\Models\ClassModel;
use Modules\Specialization\Models\Specialization;
use Modules\Specialization\Models\TrainingSystem;
use Modules\Subject\Models\Subject;

class ExamOrganizationPlan extends Model
{
    protected $table = 'exam_organization_plans';

    protected $fillable = ['name', 'exam_category', 'custom_exam_name', 'exam_attempt', 'training_system_id', 'specialization_id', 'subject_id', 'class_id', 'exam_date', 'exam_time', 'exam_form', 'exam_type', 'status', 'note'];

    protected $casts = ['exam_date' => 'date'];

    public function trainingSystem()
    {
        return $this->belongsTo(TrainingSystem::class, 'training_system_id');
    }

    public function specialization()
    {
        return $this->belongsTo(Specialization::class, 'specialization_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function actions()
    {
        return $this->hasMany(ExamOrganizationAction::class, 'plan_id');
    }

    public function proctors()
    {
        return $this->hasMany(ExamOrganizationAction::class, 'plan_id')->where('role', 'INVIGILATOR')->orderBy('id');
    }

    public function graders()
    {
        return $this->hasMany(ExamOrganizationAction::class, 'plan_id')->where('role', 'GRADER')->orderBy('id');
    }

    public function candidates()
    {
        return $this->hasMany(ExamOrganizationCandidate::class, 'plan_id');
    }

    public function logs()
    {
        return $this->hasMany(ExamOrganizationLog::class, 'plan_id')->latest();
    }
}
