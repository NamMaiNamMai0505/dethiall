<?php

namespace Modules\ExamOrganization\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Instructor\Models\Instructor;
use Modules\StandardHours\Models\ConversionCategory;

class ExamOrganizationAction extends Model
{
    protected $table = 'exam_organization_actions';

    protected $fillable = ['plan_id', 'action_type', 'name', 'status', 'note', 'instructor_id', 'conversion_category_id', 'converted_hours', 'planned_papers', 'graded_papers', 'role'];

    public function plan()
    {
        return $this->belongsTo(ExamOrganizationPlan::class, 'plan_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }

    public function conversionCategory()
    {
        return $this->belongsTo(ConversionCategory::class, 'conversion_category_id');
    }
}
