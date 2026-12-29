<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'form_id',
        'visitor_hash',
        'device_type',
        'referrer_host',
        'utm_source',
        'ip_address',
        'viewed_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
