<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workflow extends Model
{
    use HasUuids;

    protected $fillable = ['form_id', 'name', 'code_prefix', 'is_multi_stage', 'automation_rules_json'];

    protected function casts(): array
    {
        return ['is_multi_stage' => 'boolean', 'automation_rules_json' => 'array'];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(WorkflowStage::class)->orderBy('stage_number');
    }
}
