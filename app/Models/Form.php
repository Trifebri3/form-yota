<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Form extends Model
{
    use HasUuids;

    protected $fillable = [
        'code', 'slug', 'title', 'description', 'category',
        'owner_core_user_id', 'organization_scope', 'project_scope', 'short_url', 'status',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(FormVersion::class)->orderByDesc('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(FormVersion::class)->latestOfMany('version_number');
    }

    public function workflow(): HasOne
    {
        return $this->hasOne(Workflow::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class)->latest('submitted_at');
    }
}
