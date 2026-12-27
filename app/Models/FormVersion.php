<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormVersion extends Model
{
    use HasUuids;

    protected $fillable = ['form_id', 'version_number', 'fields_json', 'logic_rules_json', 'is_published', 'published_at'];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'logic_rules_json' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
