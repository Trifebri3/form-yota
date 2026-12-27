<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowStage extends Model
{
    use HasUuids;

    protected $fillable = ['workflow_id', 'stage_number', 'name', 'description', 'fields_json', 'approval_mode', 'requires_manual_approval', 'deadline_at'];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'requires_manual_approval' => 'boolean',
            'deadline_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }
}
