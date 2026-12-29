<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Submission extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'submission_code', 'form_id', 'form_version_id', 'workflow_id',
        'current_stage_id', 'submitter_name', 'submitter_email', 'status', 'access_token', 'submitted_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(WorkflowStage::class, 'current_stage_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SubmissionResponse::class)->orderBy('submitted_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SubmissionReview::class)->latest('reviewed_at');
    }
}
