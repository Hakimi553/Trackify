<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentGroup extends Model
{
    use HasFactory;

    protected $fillable = ['assignment_id', 'created_by', 'name'];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'assignment_group_members', 'assignment_group_id', 'user_id')
            ->withPivot('assignment_id')
            ->withTimestamps();
    }

    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(AssignmentGroupTask::class);
    }
}
