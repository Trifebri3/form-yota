<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FormTemplate extends Model
{
    use HasUuids;

    protected $fillable = ['category', 'name', 'description', 'fields_json', 'stages_json'];

    protected function casts(): array
    {
        return ['fields_json' => 'array', 'stages_json' => 'array'];
    }
}
