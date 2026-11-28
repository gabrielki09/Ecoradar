<?php

namespace App\Models\Collector;

use App\Casts\Time\TimeCast;
use App\Enum\Days\WeekDay;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'collector_profile_id',
    'opening_day',
    'scheduled_time_start',
    'scheduled_time_end'
])]
class CollectorProfileOpeningHour extends Model
{
    use SoftDeletes;

    protected $casts = [
        'opening_day' => WeekDay::class,
        'scheduled_time_start' => TimeCast::class,
        'scheduled_time_end' => TimeCast::class
    ];

    public function collectorProfile(): BelongsTo
    {
        return $this->belongsTo(CollectorProfile::class);
    }
}
