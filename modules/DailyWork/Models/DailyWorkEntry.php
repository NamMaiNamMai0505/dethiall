<?php

namespace Modules\DailyWork\Models;

use Illuminate\Database\Eloquent\Model;

class DailyWorkEntry extends Model
{
    public const TYPE_DAILY = 'daily';

    public const TYPE_EXTRA = 'extra';

    public const RESULTS = [
        'Chưa thực hiện',
        'Đang thực hiện',
        'Đã hoàn thành',
        'Chưa hoàn thành',
    ];

    protected $fillable = [
        'work_date',
        'type',
        'sort_order',
        'start_time',
        'end_time',
        'task',
        'commander',
        'result',
        'note',
        'created_by',
    ];

    protected $casts = [
        'work_date' => 'date',
    ];

    public function timeRangeLabel(): string
    {
        $start = $this->timeValue('start_time');
        $end = $this->timeValue('end_time');

        if ($start && $end) {
            return "{$start} - {$end}";
        }

        return $start ?: '';
    }

    public function timeValue(string $field): string
    {
        $value = (string) ($this->{$field} ?? '');

        return $value !== '' ? substr($value, 0, 5) : '';
    }
}
