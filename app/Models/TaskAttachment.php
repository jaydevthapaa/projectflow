<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Traits\LogsActivity;

class TaskAttachment extends Model
{
    use HasFactory, LogsActivity;

    public function activityLogTrackedAttributes(): array
    {
        return ['attachable_type', 'attachable_id', 'uploaded_by', 'original_name', 'mime_type', 'size', 'uploaded_at'];
    }

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'uploaded_by',
        'path',
        'disk',
        'original_name',
        'mime_type',
        'size',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
