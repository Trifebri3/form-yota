<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowStage extends Model
{
    use HasUuids;

    protected $fillable = [
        'workflow_id',
        'stage_number',
        'name',
        'description',
        'content_html',
        'visibility',
        'allowed_emails',
        'resources_json',
        'fields_json',
        'approval_mode',
        'requires_manual_approval',
        'deadline_at',
    ];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'allowed_emails' => 'array',
            'resources_json' => 'array',
            'requires_manual_approval' => 'boolean',
            'deadline_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * Tentukan apakah konten / formulir tahap ini boleh dilihat oleh peserta tertentu.
     * - public: Semua peserta boleh melihat
     * - passed_only: Hanya peserta yang sudah mencapai / melewati tahap ini (dan tidak ditolak)
     * - rejected_only: Hanya peserta yang statusnya ditolak (tidak lolos)
     * - specific_emails: Hanya akun/email tertentu yang didaftarkan admin
     */
    public function isVisibleTo(Submission $submission): bool
    {
        $vis = $this->visibility ?: 'passed_only';
        $currentNum = $submission->currentStage?->stage_number ?? 1;
        $email = strtolower(trim((string) $submission->submitter_email));

        return match ($vis) {
            'public' => true,
            'rejected_only' => $submission->status === 'rejected',
            'specific_emails' => in_array($email, array_map(
                fn ($e) => strtolower(trim((string) $e)),
                is_array($this->allowed_emails) ? $this->allowed_emails : []
            ), true),
            default => $submission->status !== 'rejected' && (
                $submission->status === 'completed' || $currentNum >= $this->stage_number
            ),
        };
    }
}
