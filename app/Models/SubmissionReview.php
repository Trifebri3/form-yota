<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SubmissionReview extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['submission_id', 'stage_id', 'reviewer_name', 'score', 'decision', 'notes', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
