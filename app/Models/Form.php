<?php

namespace App\Models;

use Carbon\Carbon;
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
        'settings_json',
    ];

    protected $casts = [
        'settings_json' => 'array',
    ];

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $settings = is_array($this->settings_json) ? $this->settings_json : [];

        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    /**
     * @return array{accepting: bool, reason: string|null, remaining: int|null}
     */
    public function availabilityStatus(): array
    {
        if ($this->status !== 'published') {
            return ['accepting' => false, 'reason' => 'Formulir sedang ditutup oleh penyelenggara.', 'remaining' => 0];
        }

        $closesAt = $this->getSetting('closes_at');
        if (! empty($closesAt)) {
            try {
                if (Carbon::parse($closesAt)->isPast()) {
                    return ['accepting' => false, 'reason' => 'Batas waktu pengisian formulir telah berakhir.', 'remaining' => 0];
                }
            } catch (\Throwable) {
            }
        }

        // Cek status buka/tutup & jadwal kedaluwarsa khusus Tahap 01 (pendaftaran awal)
        $firstStage = $this->workflow?->stages()->orderBy('stage_number')->first();
        if ($firstStage && ! $firstStage->isOpen()) {
            return [
                'accepting' => false,
                'reason' => ($firstStage->closureReason() ?? 'Pendaftaran tahap awal telah ditutup.')
                    .' Peserta yang sudah mendaftar dan memiliki Kode Pengajuan tetap dapat mengakses tahap lanjutan melalui menu Lacak Status.',
                'remaining' => 0,
            ];
        }

        $max = $this->getSetting('max_submissions');
        if (is_numeric($max) && (int) $max > 0) {
            $used = $this->submissions()->count();
            $remaining = max(0, (int) $max - $used);
            if ($remaining <= 0) {
                return ['accepting' => false, 'reason' => 'Kuota pengisian formulir sudah terpenuhi.', 'remaining' => 0];
            }

            return ['accepting' => true, 'reason' => null, 'remaining' => $remaining];
        }

        return ['accepting' => true, 'reason' => null, 'remaining' => null];
    }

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

    public function drafts(): HasMany
    {
        return $this->hasMany(FormDraft::class)->latest('last_saved_at');
    }

    public function views(): HasMany
    {
        return $this->hasMany(FormView::class);
    }
}
