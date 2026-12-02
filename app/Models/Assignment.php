<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    public const TYPES = ['individual', 'group'];

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'due_date',
        'assignment_type',
        'max_group_size',
        'attachment_path',
        'attachment_name',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(AssignmentGroup::class);
    }
}
