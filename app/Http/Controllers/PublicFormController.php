<?php

namespace App\Http\Controllers;

use App\Jobs\SendFormNotificationEmailJob;
use App\Models\Form;
use App\Models\FormDraft;
use App\Models\FormView;
use App\Models\Submission;
use App\Models\SubmissionResponse;
use App\Services\FileCompressionService;
use App\Services\SubmissionPdfBundleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PublicFormController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $form = Form::where('slug', $slug)
            ->with(['latestVersion', 'workflow.stages'])
            ->withCount('submissions')
            ->firstOrFail();

        // Catat statistik klik / kunjungan form secara otomatis
        try {
            $ua = (string) $request->userAgent();
            $device = 'desktop';
            if (preg_match('/ipad|tablet|playbook|silk/i', $ua)) {
                $device = 'tablet';
            } elseif (preg_match('/mobile|android|iphone|ipod|blackberry|opera mini/i', $ua)) {
                $device = 'mobile';
            }
            $ref = (string) $request->headers->get('referer', '');
            $refHost = $ref !== '' ? (parse_url($ref, PHP_URL_HOST) ?: null) : null;

            FormView::create([
                'form_id' => $form->id,
                'visitor_hash' => sha1(((string) $request->ip()).'|'.$ua),
                'device_type' => $device,
                'referrer_host' => $refHost ? Str::limit($refHost, 120, '') : 'Direct / Link Langsung',
                'utm_source' => $request->query('utm_source') ? Str::limit((string) $request->query('utm_source'), 80, '') : null,
                'ip_address' => $request->ip(),
                'viewed_at' => now(),
            ]);
        } catch (Throwable) {
        }

        $initialDraft = null;
        $draftToken = trim((string) $request->query('draft', ''));
        if ($draftToken !== '') {
            $foundDraft = FormDraft::where('form_id', $form->id)
                ->where('draft_token', $draftToken)
                ->first();
            if ($foundDraft) {
                $initialDraft = [
                    'draft_token' => $foundDraft->draft_token,
                    'submitter_name' => $foundDraft->submitter_name ?? '',
                    'submitter_email' => $foundDraft->submitter_email ?? '',
                    'answers' => $foundDraft->answers_json ?? [],
                    'current_segment' => (int) $foundDraft->current_segment,
                ];
            }
        }

        return Inertia::render('PublicForm', [
            'mode' => 'initial',
            'form' => $form,
            'version' => $form->latestVersion,
            'stage' => $form->workflow?->stages->first(),
            'submission' => null,
            'availability' => $form->availabilityStatus(),
            'trackLookupUrl' => route('form.track.lookup'),
            'initialDraft' => $initialDraft,
        ])->withViewData('ogMeta', $this->buildOgMeta($form));
    }

    /**
     * Simpan Draft (baik silent auto-draft tanpa diketahui user maupun tombol Simpan Draft eksplisit)
     */
    public function saveDraft(Request $request, string $slug): JsonResponse
    {
        $form = Form::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'draft_token' => ['nullable', 'string', 'max:64'],
            'submitter_name' => ['nullable', 'string', 'max:150'],
            'submitter_email' => ['nullable', 'string', 'max:190'],
            'answers' => ['nullable', 'array'],
            'current_segment' => ['nullable', 'integer', 'min:0', 'max:50'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_silent' => ['nullable', 'boolean'],
        ]);

        $token = ! empty($validated['draft_token']) ? $validated['draft_token'] : Str::random(32);

        $existing = FormDraft::where('draft_token', $token)->first();
        $isSilent = array_key_exists('is_silent', $validated)
            ? (bool) $validated['is_silent']
            : ($existing?->is_silent ?? true);

        // Jika user pernah klik Simpan Draft eksplisit, jangan ditimpa balik jadi silent
        if ($existing && ! $existing->is_silent && $isSilent) {
            $isSilent = false;
        }

        $draft = FormDraft::updateOrCreate(
            ['draft_token' => $token],
            [
                'form_id' => $form->id,
                'submitter_name' => $validated['submitter_name'] ?? $existing?->submitter_name,
                'submitter_email' => ! empty($validated['submitter_email']) ? strtolower(trim($validated['submitter_email'])) : $existing?->submitter_email,
                'answers_json' => $validated['answers'] ?? ($existing?->answers_json ?? []),
                'current_segment' => (int) ($validated['current_segment'] ?? 0),
                'progress_percent' => (int) ($validated['progress_percent'] ?? 0),
                'is_silent' => $isSilent,
                'ip_address' => $request->ip(),
                'last_saved_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'draft_token' => $draft->draft_token,
            'resume_url' => route('form.public.show', ['slug' => $form->slug]).'?draft='.$draft->draft_token,
            'saved_at' => now()->format('H:i:s').' WIB',
        ]);
    }

    public function submit(Request $request, string $slug): RedirectResponse
    {
        $form = Form::where('slug', $slug)->with(['latestVersion', 'workflow.stages'])->firstOrFail();
        $version = $form->latestVersion;
        abort_unless($version !== null, 404);

        $availability = $form->availabilityStatus();
        if (! $availability['accepting']) {
            return back()->with('flash_error', $availability['reason'] ?? 'Formulir tidak lagi menerima jawaban.');
        }

        $validated = $request->validate([
            'submitter_name' => ['required', 'string', 'max:150'],
            'submitter_email' => ['required', 'email', 'max:190'],
            'answers' => ['required', 'array'],
            'pdp_consent' => ['accepted'],
        ], [
            'pdp_consent.accepted' => 'Anda wajib menyetujui pemberitahuan pelindungan data pribadi (UU PDP) sebelum mengirim.',
        ]);

        $normalizedEmail = strtolower(trim($validated['submitter_email']));

        if ($form->getSetting('limit_one_per_email', false)) {
            $already = Submission::where('form_id', $form->id)
                ->where('submitter_email', $normalizedEmail)
                ->first();
            if ($already) {
                return back()->with('flash_error', "Email {$normalizedEmail} sudah pernah mengisi formulir ini (Kode: {$already->submission_code}).");
            }
        }

        // Simpan & kompres otomatis setiap file unggahan (gambar via GD tanpa EXIF, PDF via Ghostscript)
        $compressor = app(FileCompressionService::class);
        $processedAnswers = $validated['answers'];
        foreach ($request->file('answers', []) as $fieldKey => $uploadedFile) {
            if ($uploadedFile && $uploadedFile->isValid()) {
                $processedAnswers[$fieldKey] = $compressor->storeCompressed(
                    $uploadedFile,
                    'form-uploads/'.$form->slug
                );
            }
        }

        $workflow = $form->workflow;
        $firstStage = $workflow?->stages->first();
        $prefix = $workflow?->code_prefix ?: 'SIYOTA-FORM-'.now()->year;
        $seq = Submission::where('form_id', $form->id)->count() + 1;
        $submissionCode = sprintf('%s-%04d', $prefix, $seq);

        $submission = Submission::create([
            'submission_code' => $submissionCode,
            'form_id' => $form->id,
            'form_version_id' => $version->id,
            'workflow_id' => $workflow?->id,
            'current_stage_id' => $firstStage?->id,
            'submitter_name' => trim($validated['submitter_name']),
            'submitter_email' => $normalizedEmail,
            'status' => 'under_review',
            'access_token' => Str::random(40),
            'submitted_at' => now(),
        ]);

        SubmissionResponse::create([
            'submission_id' => $submission->id,
            'stage_id' => $firstStage?->id,
            'answers_json' => $processedAnswers,
            'submitted_at' => now(),
        ]);

        // Bersihkan draft jika berasal dari draft sebelumnya
        if ($request->filled('draft_token')) {
            FormDraft::where('draft_token', (string) $request->input('draft_token'))->delete();
        }

        // Otomatis gabungkan & kompres jawaban + semua berkas lampiran menjadi 1 file PDF lengkap
        try {
            app(SubmissionPdfBundleService::class)->generateBundle($submission);
        } catch (Throwable) {
        }

        $trackingUrl = route('form.track.show', [
            'submissionCode' => $submission->submission_code,
            'token' => $submission->access_token,
        ]);

        // Otomatis masukkan salinan jawaban + tautan tracking pribadi ke antrian email (5x retry otomatis)
        if ($form->getSetting('send_email_copy', true)) {
            SendFormNotificationEmailJob::dispatchReliable(
                submission: $submission,
                eventType: 'submitted',
                answers: $processedAnswers,
                stageName: $firstStage?->name,
                trackingUrl: $trackingUrl,
            );
        }

        return back()
            ->with('submission_code', $submissionCode)
            ->with('tracking_url', $trackingUrl)
            ->with('submitter_name_saved', $submission->submitter_name)
            ->with('flash_success', "Pendaftaran berhasil diterima! Salinan jawaban & link tracking telah dikirim ke {$normalizedEmail}.");
    }

    public function showContinuation(string $submissionCode, string $token): Response
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->with(['form.workflow.stages', 'currentStage', 'responses'])
            ->firstOrFail();

        $stagePayload = null;
        $stageAvailability = ['accepting' => true, 'reason' => null, 'remaining' => null];
        if ($submission->currentStage) {
            $stagePayload = $submission->currentStage->toArray();
            $stagePayload['resources_json'] = $this->filterStageResources($submission->currentStage->resources_json ?? []);
            if (! $submission->currentStage->isOpen()) {
                $stageAvailability = [
                    'accepting' => false,
                    'reason' => $submission->currentStage->closureReason(),
                    'remaining' => null,
                ];
            }
        }

        return Inertia::render('PublicForm', [
            'mode' => 'continuation',
            'form' => $submission->form,
            'version' => null,
            'stage' => $stagePayload,
            'submission' => [
                'submission_code' => $submission->submission_code,
                'submitter_name' => $submission->submitter_name,
                'submitter_email' => $submission->submitter_email,
                'status' => $submission->status,
                'access_token' => $submission->access_token,
            ],
            'availability' => $stageAvailability,
            'trackLookupUrl' => route('form.track.show', [
                'submissionCode' => $submission->submission_code,
                'token' => $submission->access_token,
            ]),
        ])->withViewData('ogMeta', $this->buildOgMeta($submission->form));
    }

    public function submitContinuation(Request $request, string $submissionCode, string $token): RedirectResponse
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->with(['form', 'currentStage'])
            ->firstOrFail();

        if ($submission->currentStage && ! $submission->currentStage->isOpen()) {
            return back()->with('flash_error', $submission->currentStage->closureReason() ?? 'Tahap ini sudah ditutup.');
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $compressor = app(FileCompressionService::class);
        $processedAnswers = $validated['answers'];
        foreach ($request->file('answers', []) as $fieldKey => $uploadedFile) {
            if ($uploadedFile && $uploadedFile->isValid()) {
                $processedAnswers[$fieldKey] = $compressor->storeCompressed(
                    $uploadedFile,
                    'form-uploads/'.($submission->form?->slug ?? 'general')
                );
            }
        }

        SubmissionResponse::create([
            'submission_id' => $submission->id,
            'stage_id' => $submission->current_stage_id,
            'answers_json' => $processedAnswers,
            'submitted_at' => now(),
        ]);

        $submission->update(['status' => 'under_review']);

        $trackingUrl = route('form.track.show', [
            'submissionCode' => $submission->submission_code,
            'token' => $submission->access_token,
        ]);

        SendFormNotificationEmailJob::dispatchReliable(
            submission: $submission,
            eventType: 'submitted',
            answers: $processedAnswers,
            stageName: $submission->currentStage?->name,
            trackingUrl: $trackingUrl,
        );

        return redirect($trackingUrl)
            ->with('flash_success', 'Jawaban tahap lanjutan berhasil dikirim! Status Anda kembali dalam peninjauan.');
    }

    /**
     * Halaman Tracking Ala Paket (/track/{submissionCode}/{token})
     */
    public function track(string $submissionCode, string $token): Response
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->with([
                'form.workflow.stages',
                'currentStage',
                'responses.stage',
                'reviews',
            ])
            ->firstOrFail();

        $stages = $submission->form?->workflow?->stages ?? collect();
        $currentNum = $submission->currentStage?->stage_number ?? 1;

        $timeline = $stages->map(function ($stage) use ($submission, $currentNum) {
            $state = 'pending';
            if ($submission->status === 'completed') {
                $state = 'done';
            } elseif ($stage->stage_number < $currentNum) {
                $state = 'done';
            } elseif ($stage->stage_number === $currentNum) {
                $state = $submission->status === 'rejected' ? 'rejected' : 'current';
            }

            $canViewContent = $stage->isVisibleTo($submission);

            $hasStageFields = $canViewContent && ! empty($stage->fields_json);
            $stageSubmitted = $submission->responses->contains('stage_id', $stage->id);
            $stageOpen = $stage->isOpen();
            $canFillStageForm = $hasStageFields
                && $stageOpen
                && $stage->id === $submission->current_stage_id
                && ! in_array($submission->status, ['completed', 'rejected'], true);

            return [
                'id' => $stage->id,
                'stage_number' => $stage->stage_number,
                'name' => $stage->name,
                'description' => $stage->description,
                'visibility' => $stage->visibility ?: 'passed_only',
                'can_view_content' => $canViewContent,
                'content_html' => $canViewContent ? $stage->content_html : null,
                'resources' => $canViewContent ? $this->filterStageResources($stage->resources_json ?? []) : [],
                'has_fields' => $hasStageFields,
                'stage_is_open' => $stageOpen,
                'stage_closed_reason' => $stageOpen ? null : $stage->closureReason(),
                'stage_form_submitted' => $stageSubmitted,
                'stage_form_url' => $canFillStageForm
                    ? route('form.continuation.show', ['submissionCode' => $submission->submission_code, 'token' => $submission->access_token])
                    : null,
                'state' => $state,
            ];
        })->values();

        $hasContinuationFields = ! empty($submission->currentStage?->fields_json)
            && ! in_array($submission->status, ['completed', 'rejected'], true);

        return Inertia::render('TrackSubmission', [
            'submission' => [
                'submission_code' => $submission->submission_code,
                'submitter_name' => $submission->submitter_name,
                'submitter_email' => $submission->submitter_email,
                'status' => $submission->status,
                'submitted_at' => optional($submission->submitted_at)->translatedFormat('d M Y, H:i').' WIB',
                'updated_at' => optional($submission->updated_at)->translatedFormat('d M Y, H:i').' WIB',
                'current_stage_name' => $submission->currentStage?->name ?? 'Tahap Awal',
                'access_token' => $submission->access_token,
            ],
            'form' => [
                'title' => $submission->form?->title,
                'slug' => $submission->form?->slug,
                'organization_scope' => $submission->form?->organization_scope ?? 'Yayasan Yota Wujudkan Asa',
            ],
            'timeline' => $timeline,
            'responses' => $submission->responses->map(fn ($r) => [
                'id' => $r->id,
                'stage_name' => $r->stage?->name ?? 'Pendaftaran Awal',
                'answers' => $r->answers_json ?? [],
                'submitted_at' => optional($r->submitted_at)->translatedFormat('d M Y, H:i').' WIB',
            ])->values(),
            'reviews' => $submission->reviews->map(fn ($rv) => [
                'id' => $rv->id,
                'decision' => $rv->decision,
                'notes' => $rv->notes,
                'reviewed_at' => ($rv->reviewed_at ?? $rv->created_at)
                    ? ($rv->reviewed_at ?? $rv->created_at)->translatedFormat('d M Y, H:i').' WIB'
                    : '',
            ])->values(),
            'continuationUrl' => $hasContinuationFields
                ? route('form.continuation.show', ['submissionCode' => $submission->submission_code, 'token' => $submission->access_token])
                : null,
            'deleteUrl' => route('form.track.destroy', ['submissionCode' => $submission->submission_code, 'token' => $submission->access_token]),
        ]);
    }

    /**
     * Halaman Cari Status Tracking Manual (/track) pakai Submission ID + Email
     */
    public function trackLookup(Request $request): Response|RedirectResponse
    {
        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'submission_code' => ['required', 'string', 'max:80'],
                'submitter_email' => ['required', 'email', 'max:190'],
            ]);

            $found = Submission::where('submission_code', trim($validated['submission_code']))
                ->where('submitter_email', strtolower(trim($validated['submitter_email'])))
                ->first();

            if (! $found) {
                return back()->with('flash_error', 'Data tidak ditemukan. Pastikan Submission ID dan Email sesuai dengan yang Anda kirimkan.');
            }

            return redirect()->route('form.track.show', [
                'submissionCode' => $found->submission_code,
                'token' => $found->access_token,
            ]);
        }

        return Inertia::render('TrackSubmission', [
            'lookupOnly' => true,
        ]);
    }

    /**
     * Hak Penghapusan Data Pribadi (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi)
     */
    public function destroySelf(string $submissionCode, string $token): RedirectResponse
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->firstOrFail();

        $code = $submission->submission_code;
        // Soft-delete: hilang sepenuhnya dari sisi peserta & email berhenti, namun arsip tetap tersimpan untuk audit Admin
        $submission->delete();

        return redirect()->route('form.track.lookup')
            ->with('flash_success', "Data pengajuan {$code} telah dihapus dari akses Anda dan tidak lagi menerima email notifikasi.");
    }

    private function buildOgMeta(?Form $form): array
    {
        if (! $form) {
            return [];
        }

        $banner = trim((string) $form->getSetting('banner_url', ''));
        if ($banner !== '') {
            $image = str_starts_with($banner, 'http://') || str_starts_with($banner, 'https://')
                ? $banner
                : url($banner);
        } else {
            $image = url('/og-share.jpg');
        }

        $desc = trim((string) preg_replace('/\s+/', ' ', (string) ($form->description ?? '')));

        return [
            'title' => $form->title.' — SIYOTA FORM',
            'description' => $desc !== '' ? Str::limit($desc, 180) : 'Formulir resmi Yayasan Yota Wujudkan Asa (Yota Adiwidya Center).',
            'image' => $image,
            'url' => url()->current(),
        ];
    }

    /**
     * Saring tautan/tombol rahasia tahap di sisi server agar URL tidak pernah bocor setelah kedaluwarsa.
     *
     * @param  array<int, array<string, mixed>>  $resources
     * @return array<int, array<string, mixed>>
     */
    private function filterStageResources(array $resources): array
    {
        return collect($resources)->map(function ($res) {
            $expiresAtRaw = $res['expires_at'] ?? null;
            $isExpired = false;
            $expiresLabel = null;

            if (! empty($expiresAtRaw)) {
                try {
                    $dt = \Illuminate\Support\Carbon::parse((string) $expiresAtRaw);
                    $isExpired = $dt->isPast();
                    $expiresLabel = $dt->translatedFormat('d M Y, H:i').' WIB';
                } catch (Throwable) {
                }
            }

            return [
                'label' => (string) ($res['label'] ?? 'Tautan'),
                'url' => $isExpired ? null : (string) ($res['url'] ?? ''),
                'is_expired' => $isExpired,
                'expires_at_label' => $expiresLabel,
            ];
        })->values()->all();
    }
}
