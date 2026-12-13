<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentGroupTask extends Model
{
    use HasFactory;

    protected $fillable = ['assignment_group_id', 'user_id', 'task_description', 'completed'];

    protected function casts(): array
    {
        return ['completed' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AssignmentGroup::class, 'assignment_group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
