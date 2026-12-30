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
        'is_active',
        'deadline_at',
    ];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'allowed_emails' => 'array',
            'resources_json' => 'array',
            'requires_manual_approval' => 'boolean',
            'is_active' => 'boolean',
            'deadline_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function isOpen(): bool
    {
        if ($this->is_active === false) {
            return false;
        }

        if ($this->deadline_at !== null && $this->deadline_at->isPast()) {
            return false;
        }

        return true;
    }

    public function closureReason(): ?string
    {
        if ($this->is_active === false) {
            return "Tahap \"{$this->name}\" telah ditutup oleh penyelenggara.";
        }

        if ($this->deadline_at !== null && $this->deadline_at->isPast()) {
            return "Batas waktu pengisian untuk \"{$this->name}\" telah berakhir pada ".$this->deadline_at->translatedFormat('d M Y, H:i').' WIB.';
        }

        return null;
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
