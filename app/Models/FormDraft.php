<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormDraft extends Model
{
    use HasUuids;

    protected $fillable = [
        'form_id',
        'draft_token',
        'submitter_name',
        'submitter_email',
        'answers_json',
        'current_segment',
        'progress_percent',
        'is_silent',
        'ip_address',
        'last_saved_at',
    ];

    protected $casts = [
        'answers_json' => 'array',
        'is_silent' => 'boolean',
        'last_saved_at' => 'datetime',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
