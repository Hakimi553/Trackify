<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Assignment extends Model
{
    use HasFactory;

    public const TYPES = ['individual', 'group'];

    public const DEADLINE_TIMEZONE = 'Asia/Kuala_Lumpur';

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'due_date',
        'due_time',
        'assignment_type',
        'max_group_size',
        'attachment_path',
        'attachment_name',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function deadlineAt(): Carbon
    {
        return Carbon::parse(
            $this->due_date->format('Y-m-d').' '.($this->due_time ?: '23:59:00'),
            self::DEADLINE_TIMEZONE,
        );
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(AssignmentGroup::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
