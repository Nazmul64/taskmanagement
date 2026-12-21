<?php

namespace App\Modules\Task\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskSubmissionEvidence extends Model
{
    protected $table = 'task_submission_evidences';

    protected $fillable = [
        'task_submission_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size_kb',
        'evidence_type',
        'file_hash',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(TaskSubmission::class, 'task_submission_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (str_starts_with($this->file_path, 'uploads/')) {
            return asset($this->file_path);
        }

        return asset('storage/'.$this->file_path);
    }
}
