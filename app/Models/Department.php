<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\LogsActivity;

class Department extends Model
{
    use HasFactory, LogsActivity;

    public function activityLogTrackedAttributes(): array
    {
        return ['name', 'description', 'department_head_id'];
    }

    protected $fillable = [
        'name',
        'description',
        'department_head_id',
    ];

    public function departmentHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'department_head_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
