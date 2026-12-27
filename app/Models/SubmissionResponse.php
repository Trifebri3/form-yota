<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionResponse extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['submission_id', 'stage_id', 'answers_json', 'submitted_at'];

    protected function casts(): array
    {
        return ['answers_json' => 'array', 'submitted_at' => 'datetime'];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(WorkflowStage::class, 'stage_id');
    }
}
