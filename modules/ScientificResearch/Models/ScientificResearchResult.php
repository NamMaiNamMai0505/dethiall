<?php

namespace Modules\ScientificResearch\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScientificResearchResult extends Model
{
    use SoftDeletes;

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_UNIT_FORWARDED = 'UNIT_FORWARDED';

    public const STATUS_PENDING_APPROVAL = 'PENDING_APPROVAL';

    public const STATUS_ACCEPTED = 'ACCEPTED';

    public const STATUS_NEEDS_REVISION = 'NEEDS_REVISION';

    public const STATUS_REJECTED = 'REJECTED';

    public static function statusLabels(): array
    {
        return [
            self::STATUS_SUBMITTED => 'Chờ Chỉ huy đơn vị gửi duyệt',
            self::STATUS_UNIT_FORWARDED => 'Chờ Cơ quan KHQS tiếp nhận',
            self::STATUS_PENDING_APPROVAL => 'Chờ phê duyệt kết quả',
            self::STATUS_ACCEPTED => 'Hoàn thành, đã lưu kho',
            self::STATUS_NEEDS_REVISION => 'Yêu cầu bổ sung hoàn thiện',
            self::STATUS_REJECTED => 'Không phê duyệt kết quả',
        ];
    }

    protected $fillable = [
        'registration_id',
        'completed_on',
        'implementation_year',
        'summary',
        'status',
        'submitted_at',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'council_id',
        'council_conclusion',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'completed_on' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(ScientificResearchRegistration::class, 'registration_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ScientificResearchFile::class, 'owner_id')
            ->where('owner_type', 'result');
    }

    public function council(): BelongsTo
    {
        return $this->belongsTo(ScientificResearchCouncil::class, 'council_id');
    }
}
