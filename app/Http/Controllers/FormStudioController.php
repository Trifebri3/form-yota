<?php

namespace App\Http\Controllers;

use App\Jobs\SendBroadcastEmailJob;
use App\Jobs\SendFormNotificationEmailJob;
use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\FormVersion;
use App\Models\FormView;
use App\Models\Submission;
use App\Models\SubmissionReview;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use App\Services\ExcelExportService;
use App\Services\FileCompressionService;
use App\Services\SubmissionPdfBundleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FormStudioController extends Controller
{
    public function dashboard(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            // Semua tim internal cukup 1x login lewat SIYOTA Access
            if (! app()->environment('testing')) {
                return redirect()->away(rtrim((string) config('yota.access_url', 'https://access.siyota.or.id'), '/').'/?next=form');
            }

            return Inertia::render('Dashboard', [
                'forms' => [],
                'templates' => FormTemplate::orderBy('category')->get(),
                'stats' => ['total_forms' => 0, 'total_submissions' => 0, 'pending_reviews' => 0],
            ]);
        }

        $forms = Form::with(['latestVersion', 'workflow.stages'])
            ->withCount(['submissions', 'views', 'drafts'])
            ->latest()
            ->get();

        return Inertia::render('Dashboard', [
            'forms' => $forms,
            'templates' => FormTemplate::orderBy('category')->get(),
            'stats' => [
                'total_forms' => $forms->count(),
                'total_submissions' => Submission::count(),
                'pending_reviews' => Submission::where('status', 'under_review')->count(),
                'total_views' => FormView::count(),
            ],
        ]);
    }

    public function createFromTemplate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'template_id' => ['nullable', 'uuid', 'exists:form_templates,id'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:50'],
            'project_scope' => ['nullable', 'string', 'max:100'],
        ]);

        $template = ! empty($validated['template_id']) ? FormTemplate::find($validated['template_id']) : null;
        $slug = Str::slug($validated['title']).'-'.Str::lower(Str::random(4));
        $code = 'FRM-'.strtoupper(Str::random(6));

        $form = Form::create([
            'code' => $code,
            'slug' => $slug,
            'title' => $validated['title'],
            'description' => $template?->description ?? 'Formulir operasional SIYOTA Internal Workspace.',
            'category' => $validated['category'],
            'owner_core_user_id' => $user->core_user_id,
            'project_scope' => $validated['project_scope'] ?? 'SIYOTA Internal',
            'status' => 'published',
        ]);

        $fields = $template?->fields_json ?? [
            ['key' => 'peran_pilihan', 'type' => 'dropdown', 'label' => 'Kategori Pendaftar', 'required' => true, 'options' => ['Volunteer', 'Internship', 'Partner', 'Other']],
            ['key' => 'pengalaman_organisasi', 'type' => 'long_text', 'label' => 'Pengalaman Organisasi', 'required' => false, 'show_if' => ['field' => 'peran_pilihan', 'equals' => 'Volunteer']],
            ['key' => 'motivasi', 'type' => 'long_text', 'label' => 'Motivasi Bergabung', 'required' => true],
            ['key' => 'persetujuan', 'type' => 'agreement', 'label' => 'Saya menyetujui ketentuan & privasi data SIYOTA', 'required' => true],
        ];

        FormVersion::create([
            'form_id' => $form->id,
            'version_number' => 1,
            'fields_json' => $fields,
            'logic_rules_json' => [],
            'is_published' => true,
            'published_at' => now(),
        ]);

        $workflow = Workflow::create([
            'form_id' => $form->id,
            'name' => "Workflow {$form->title}",
            'code_prefix' => 'SIYOTA-'.strtoupper(Str::slug($validated['category'])).'-'.now()->year,
            'is_multi_stage' => true,
        ]);

        $stages = $template?->stages_json ?? [
            ['stage_number' => 1, 'name' => 'Registration', 'description' => 'Pendaftaran awal & kelengkapan identitas', 'fields_json' => []],
            ['stage_number' => 2, 'name' => 'Administrative Selection', 'description' => 'Verifikasi berkas oleh reviewer', 'fields_json' => []],
            ['stage_number' => 3, 'name' => 'Final Approval & Onboarding', 'description' => 'Konfirmasi kesediaan peserta', 'fields_json' => [['key' => 'konfirmasi_hadir', 'type' => 'dropdown', 'label' => 'Konfirmasi Kesediaan', 'required' => true, 'options' => ['Ya, Saya Bersedia', 'Mengundurkan Diri']]]],
        ];

        foreach ($stages as $s) {
            WorkflowStage::create([
                'workflow_id' => $workflow->id,
                'stage_number' => $s['stage_number'],
                'name' => $s['name'],
                'description' => $s['description'] ?? null,
                'fields_json' => $s['fields_json'] ?? [],
                'approval_mode' => 'manual',
                'requires_manual_approval' => true,
            ]);
        }

        return redirect()->route('form.studio', $form)
            ->with('flash_success', "Formulir {$form->title} berhasil dibuat (Versi 1).");
    }

    public function studio(Request $request, Form $form): Response
    {
        abort_unless($request->user() !== null, 401);

        $form->load([
            'versions',
            'latestVersion',
            'workflow.stages',
            'submissions' => fn ($q) => $q->withTrashed()->latest('submitted_at'),
            'submissions.currentStage',
            'submissions.responses.stage',
            'submissions.reviews',
            'drafts',
        ]);

        $totalViews = FormView::where('form_id', $form->id)->count();
        $uniqueVisitors = FormView::where('form_id', $form->id)->distinct('visitor_hash')->count('visitor_hash');
        $viewsToday = FormView::where('form_id', $form->id)->where('viewed_at', '>=', now()->startOfDay())->count();
        $submissionsCount = $form->submissions->count();
        $draftsCount = $form->drafts->count();
        $conversionRate = $totalViews > 0 ? round(($submissionsCount / $totalViews) * 100, 1) : 0.0;

        $deviceBreakdown = FormView::where('form_id', $form->id)
            ->selectRaw('device_type, COUNT(*) as total')
            ->groupBy('device_type')
            ->pluck('total', 'device_type')
            ->all();

        $topReferrers = FormView::where('form_id', $form->id)
            ->selectRaw('COALESCE(referrer_host, "Direct / Link Langsung") as source, COUNT(*) as total')
            ->groupBy('source')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($r) => ['source' => $r->source, 'total' => (int) $r->total])
            ->values()
            ->all();

        $daily7d = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dayViews = FormView::where('form_id', $form->id)
                ->whereBetween('viewed_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->count();
            $daySubs = $form->submissions
                ->filter(fn ($s) => $s->submitted_at && $s->submitted_at->isSameDay($day))
                ->count();
            $daily7d[] = [
                'date' => $day->format('d M'),
                'views' => $dayViews,
                'submissions' => $daySubs,
            ];
        }

        return Inertia::render('FormStudio', [
            'form' => $form,
            'publicUrl' => route('form.public.show', ['slug' => $form->slug]),
            'analytics' => [
                'total_views' => $totalViews,
                'unique_visitors' => $uniqueVisitors,
                'views_today' => $viewsToday,
                'submissions_count' => $submissionsCount,
                'drafts_count' => $draftsCount,
                'conversion_rate' => $conversionRate,
                'devices' => [
                    'mobile' => (int) ($deviceBreakdown['mobile'] ?? 0),
                    'desktop' => (int) ($deviceBreakdown['desktop'] ?? 0),
                    'tablet' => (int) ($deviceBreakdown['tablet'] ?? 0),
                ],
                'top_referrers' => $topReferrers,
                'daily_7d' => $daily7d,
            ],
        ]);
    }

    public function updateSettings(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:draft,published,closed'],
            'organization_scope' => ['nullable', 'string', 'max:150'],
            'project_scope' => ['nullable', 'string', 'max:150'],
            'max_submissions' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'closes_at' => ['nullable', 'date'],
            'limit_one_per_email' => ['boolean'],
            'show_sidebar_info' => ['boolean'],
            'send_email_copy' => ['boolean'],
            'contact_info' => ['nullable', 'string', 'max:250'],
            'banner_file' => ['nullable', 'image', 'max:6144'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        $currentSettings = is_array($form->settings_json) ? $form->settings_json : [];
        $bannerUrl = $currentSettings['banner_url'] ?? null;

        if ($request->boolean('remove_banner')) {
            $bannerUrl = null;
        }
        if ($request->hasFile('banner_file') && $request->file('banner_file')->isValid()) {
            $bannerUrl = app(FileCompressionService::class)->storeCompressed(
                $request->file('banner_file'),
                'form-banners',
                false,
                1600,
                82
            );
        }

        $settings = array_merge($currentSettings, [
            'max_submissions' => $validated['max_submissions'] ?? null,
            'closes_at' => $validated['closes_at'] ?? null,
            'limit_one_per_email' => (bool) ($validated['limit_one_per_email'] ?? false),
            'show_sidebar_info' => (bool) ($validated['show_sidebar_info'] ?? true),
            'send_email_copy' => (bool) ($validated['send_email_copy'] ?? true),
            'contact_info' => $validated['contact_info'] ?? null,
            'banner_url' => $bannerUrl,
        ]);

        $form->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'status' => $validated['status'],
            'organization_scope' => $validated['organization_scope'] ?? 'Yayasan Yota Wujudkan Asa',
            'project_scope' => $validated['project_scope'] ?? $form->project_scope,
            'settings_json' => $settings,
        ]);

        return back()->with('flash_success', 'Pengaturan & informasi formulir berhasil disimpan.');
    }

    public function publishVersion(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.key' => ['required', 'string', 'max:80'],
            'fields.*.type' => ['required', 'string', 'max:40'],
            'fields.*.label' => ['required', 'string', 'max:300'],
            'fields.*.required' => ['boolean'],
            'fields.*.placeholder' => ['nullable', 'string', 'max:250'],
            'fields.*.description' => ['nullable', 'string', 'max:600'],
            'fields.*.help_label' => ['nullable', 'string', 'max:200'],
            'fields.*.help_url' => ['nullable', 'string', 'max:500'],
            'fields.*.accept' => ['nullable', 'string', 'max:120'],
            'fields.*.checkbox_text' => ['nullable', 'string', 'max:400'],
            'fields.*.options' => ['nullable', 'array'],
            'fields.*.show_if' => ['nullable', 'array'],
        ]);

        $nextVersion = ((int) $form->versions()->max('version_number')) + 1;

        FormVersion::create([
            'form_id' => $form->id,
            'version_number' => $nextVersion,
            'fields_json' => $validated['fields'],
            'logic_rules_json' => [],
            'is_published' => true,
            'published_at' => now(),
        ]);

        return back()->with('flash_success', "Versi v{$nextVersion} berhasil dipublikasikan tanpa merusak data respons lama.");
    }

    public function addStage(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'extra_question' => ['nullable', 'string', 'max:200'],
        ]);

        $workflow = $form->workflow()->firstOrCreate([], [
            'name' => "Workflow {$form->title}",
            'code_prefix' => 'SIYOTA-FORM-'.now()->year,
            'is_multi_stage' => true,
        ]);

        $nextNum = ((int) $workflow->stages()->max('stage_number')) + 1;
        $stageFields = ! empty($validated['extra_question'])
            ? [['key' => 'stage_'.$nextNum.'_answer', 'type' => 'long_text', 'label' => $validated['extra_question'], 'required' => true]]
            : [];

        WorkflowStage::create([
            'workflow_id' => $workflow->id,
            'stage_number' => $nextNum,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'fields_json' => $stageFields,
            'approval_mode' => 'manual',
            'requires_manual_approval' => true,
        ]);

        return back()->with('flash_success', "Tahap {$nextNum} ({$validated['name']}) ditambahkan ke workflow.");
    }

    public function updateStage(Request $request, Form $form, WorkflowStage $stage): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);
        abort_unless($stage->workflow && $stage->workflow->form_id === $form->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'content_html' => ['nullable', 'string', 'max:100000'],
            'visibility' => ['required', 'in:public,passed_only,rejected_only,specific_emails'],
            'allowed_emails_text' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
            'deadline_at' => ['nullable', 'date'],
            'resources' => ['nullable', 'array'],
            'resources.*.label' => ['required_with:resources.*.url', 'string', 'max:120'],
            'resources.*.url' => ['required_with:resources.*.label', 'string', 'max:500'],
            'resources.*.expires_at' => ['nullable', 'date'],
            'fields' => ['nullable', 'array'],
        ]);

        $allowedEmails = [];
        if (! empty($validated['allowed_emails_text'])) {
            $allowedEmails = collect(preg_split('/[\s,;]+/', $validated['allowed_emails_text']))
                ->map(fn ($e) => strtolower(trim((string) $e)))
                ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values()
                ->all();
        }

        $resources = collect($validated['resources'] ?? [])
            ->filter(fn ($r) => ! empty($r['label']) && ! empty($r['url']))
            ->map(fn ($r) => [
                'label' => trim((string) $r['label']),
                'url' => trim((string) $r['url']),
                'expires_at' => ! empty($r['expires_at']) ? (string) $r['expires_at'] : null,
            ])
            ->values()
            ->all();

        $stage->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'content_html' => $validated['content_html'] ?? null,
            'visibility' => $validated['visibility'],
            'allowed_emails' => $allowedEmails,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : ($stage->is_active ?? true),
            'deadline_at' => array_key_exists('deadline_at', $validated) ? ($validated['deadline_at'] ?: null) : $stage->deadline_at,
            'resources_json' => $resources,
            'fields_json' => $validated['fields'] ?? ($stage->fields_json ?? []),
        ]);

        return back()->with('flash_success', "Konten, visibilitas & formulir untuk {$stage->name} berhasil diperbarui.");
    }

    public function toggleStage(Request $request, Form $form, WorkflowStage $stage): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);
        abort_unless($stage->workflow && $stage->workflow->form_id === $form->id, 404);

        $nextActive = ! ($stage->is_active ?? true);
        $stage->update(['is_active' => $nextActive]);

        $statusLabel = $nextActive ? 'diaktifkan kembali' : 'dinonaktifkan (ditutup)';

        return back()->with('flash_success', "Tahap \"{$stage->name}\" berhasil {$statusLabel}.");
    }

    public function deleteStage(Request $request, Form $form, WorkflowStage $stage): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);
        abort_unless($stage->workflow && $stage->workflow->form_id === $form->id, 404);

        $workflow = $stage->workflow;
        $deletedName = $stage->name;

        // Pindahkan submission yang sedang berada di tahap ini ke tahap sebelumnya (atau pertama) agar aman dari FK constraint
        $fallbackStage = $workflow->stages()
            ->where('id', '!=', $stage->id)
            ->where('stage_number', '<', $stage->stage_number)
            ->orderByDesc('stage_number')
            ->first()
            ?? $workflow->stages()->where('id', '!=', $stage->id)->orderBy('stage_number')->first();

        Submission::where('current_stage_id', $stage->id)->update([
            'current_stage_id' => $fallbackStage?->id,
        ]);

        $stage->delete();

        // Urutkan ulang nomor tahap (1, 2, 3, ...) secara rapi
        $remaining = $workflow->stages()->orderBy('stage_number')->get();
        foreach ($remaining as $index => $remStage) {
            $newNum = $index + 1;
            if ((int) $remStage->stage_number !== $newNum) {
                $remStage->update(['stage_number' => $newNum]);
            }
        }

        return back()->with('flash_success', "Tahap \"{$deletedName}\" berhasil dihapus.");
    }

    public function destroyForm(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $title = $form->title;
        $form->delete();

        return redirect()->route('form.dashboard')
            ->with('flash_success', "Formulir \"{$title}\" berhasil dihapus.");
    }

    public function uploadMedia(Request $request, Form $form): JsonResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'image.required' => 'Pilih file gambar terlebih dahulu.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar yang didukung: JPG, PNG, WebP, atau GIF.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $url = app(FileCompressionService::class)->storeCompressed(
            $validated['image'],
            'uploads/stage-media/'.$form->id,
            true,
            1400,
            80
        );

        return response()->json([
            'url' => $url,
        ], 201);
    }

    public function saveEmailTemplates(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'templates' => ['required', 'array'],
            'templates.*.key' => ['required', 'string', 'max:60'],
            'templates.*.label' => ['required', 'string', 'max:120'],
            'templates.*.subject' => ['required', 'string', 'max:200'],
            'templates.*.body' => ['required', 'string', 'max:10000'],
        ]);

        $settings = is_array($form->settings_json) ? $form->settings_json : [];
        $settings['email_templates'] = array_values($validated['templates']);
        $form->update(['settings_json' => $settings]);

        return back()->with('flash_success', 'Template pesan email berhasil disimpan.');
    }

    public function sendBroadcastEmail(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'audience' => ['required', 'in:all,passed,rejected,under_review,stage,custom'],
            'stage_id' => ['nullable', 'string'],
            'custom_emails' => ['nullable', 'string', 'max:8000'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'subject.required' => 'Subjek email wajib diisi.',
            'body.required' => 'Isi pesan email wajib diisi.',
        ]);

        $organizerName = $form->organization_scope ?: 'Yayasan Yota Wujudkan Asa';
        $recipients = [];

        if ($validated['audience'] === 'custom') {
            $emails = collect(preg_split('/[\s,;]+/', (string) ($validated['custom_emails'] ?? '')))
                ->map(fn ($e) => strtolower(trim((string) $e)))
                ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values();

            foreach ($emails as $em) {
                $recipients[] = [
                    'email' => $em,
                    'nama' => 'Peserta',
                    'kode' => '-',
                    'tahap' => '-',
                    'tracking_url' => route('form.track.lookup'),
                    'continuation_url' => null,
                ];
            }
        } else {
            // Hanya kirim ke peserta aktif (yang belum menghapus data)
            $query = $form->submissions()->with('currentStage');
            match ($validated['audience']) {
                'passed' => $query->whereIn('status', ['stage_unlocked', 'completed']),
                'rejected' => $query->where('status', 'rejected'),
                'under_review' => $query->where('status', 'under_review'),
                'stage' => $query->when(! empty($validated['stage_id']), fn ($q) => $q->where('current_stage_id', $validated['stage_id'])),
                default => null,
            };

            $subs = $query->get();
            foreach ($subs as $sub) {
                if (! filter_var($sub->submitter_email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                $trackingUrl = route('form.track.show', [
                    'submissionCode' => $sub->submission_code,
                    'token' => $sub->access_token,
                ]);
                $continuationUrl = route('form.continuation.show', [
                    'submissionCode' => $sub->submission_code,
                    'token' => $sub->access_token,
                ]);
                $recipients[] = [
                    'email' => $sub->submitter_email,
                    'nama' => $sub->submitter_name ?: 'Peserta',
                    'kode' => $sub->submission_code,
                    'tahap' => $sub->currentStage?->name ?? 'Tahap Awal',
                    'tracking_url' => $trackingUrl,
                    'continuation_url' => $continuationUrl,
                ];
            }
        }

        if (count($recipients) === 0) {
            return back()->with('flash_error', 'Tidak ada penerima yang cocok dengan target yang dipilih.');
        }

        foreach ($recipients as $idx => $rec) {
            $replaceMap = [
                '{nama}' => $rec['nama'],
                '{email}' => $rec['email'],
                '{kode}' => $rec['kode'],
                '{tahap}' => $rec['tahap'],
                '{program}' => $form->title,
                '{link_tracking}' => $rec['tracking_url'],
                '{link_lanjutan}' => $rec['continuation_url'] ?? $rec['tracking_url'],
            ];

            $finalSubject = strtr($validated['subject'], $replaceMap);
            $finalBody = strtr($validated['body'], $replaceMap);

            SendBroadcastEmailJob::dispatch(
                recipientEmail: $rec['email'],
                mailSubject: $finalSubject,
                renderedBody: $finalBody,
                organizerName: $organizerName,
                trackingUrl: $rec['tracking_url'],
                continuationUrl: $rec['continuation_url'],
            )->delay(now()->addSeconds($idx * 2));
        }

        // Catat 10 riwayat pengiriman broadcast terakhir
        $settings = is_array($form->settings_json) ? $form->settings_json : [];
        $logs = is_array($settings['broadcast_logs'] ?? null) ? $settings['broadcast_logs'] : [];
        array_unshift($logs, [
            'sent_at' => now()->translatedFormat('d M Y, H:i').' WIB',
            'audience' => $validated['audience'],
            'subject' => $validated['subject'],
            'count' => count($recipients),
            'sender' => $request->user()?->full_name ?? 'Admin',
        ]);
        $settings['broadcast_logs'] = array_slice($logs, 0, 10);
        $form->update(['settings_json' => $settings]);

        return back()->with('flash_success', count($recipients).' email serentak berhasil dimasukkan ke antrian kirim otomatis.');
    }

    public function reviewSubmission(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,revision'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        SubmissionReview::create([
            'submission_id' => $submission->id,
            'stage_id' => $submission->current_stage_id,
            'reviewer_name' => $user->full_name,
            'score' => $validated['score'] ?? null,
            'decision' => $validated['decision'],
            'notes' => $validated['notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        $trackingUrl = route('form.track.show', [
            'submissionCode' => $submission->submission_code,
            'token' => $submission->access_token,
        ]);

        if ($validated['decision'] === 'approved') {
            $currentStage = $submission->currentStage;
            $nextStage = $submission->workflow?->stages()
                ->where('stage_number', '>', $currentStage?->stage_number ?? 0)
                ->where(function ($q) {
                    $q->whereNull('visibility')->orWhere('visibility', '!=', 'rejected_only');
                })
                ->orderBy('stage_number')
                ->first();

            if ($nextStage) {
                $submission->update([
                    'current_stage_id' => $nextStage->id,
                    'status' => 'stage_unlocked',
                ]);

                $continuationUrl = route('form.continuation.show', [
                    'submissionCode' => $submission->submission_code,
                    'token' => $submission->access_token,
                ]);

                SendFormNotificationEmailJob::dispatchReliable(
                    submission: $submission,
                    eventType: 'stage_advanced',
                    stageName: $nextStage->name,
                    notes: $validated['notes'] ?? null,
                    trackingUrl: $trackingUrl,
                    continuationUrl: $continuationUrl,
                );

                return back()->with('flash_success', "{$submission->submission_code} lolos ke Tahap {$nextStage->stage_number}: {$nextStage->name}. Email notifikasi & link tracking telah masuk antrian kirim.");
            }

            $submission->update(['status' => 'completed']);

            SendFormNotificationEmailJob::dispatchReliable(
                submission: $submission,
                eventType: 'completed',
                stageName: $currentStage?->name,
                notes: $validated['notes'] ?? null,
                trackingUrl: $trackingUrl,
            );

            return back()->with('flash_success', "{$submission->submission_code} disetujui, seluruh tahap selesai & email konfirmasi masuk antrian kirim.");
        }

        $submission->update(['status' => $validated['decision'] === 'rejected' ? 'rejected' : 'under_review']);

        if ($validated['decision'] === 'rejected') {
            SendFormNotificationEmailJob::dispatchReliable(
                submission: $submission,
                eventType: 'rejected',
                notes: $validated['notes'] ?? null,
                trackingUrl: $trackingUrl,
            );
        }

        return back()->with('flash_success', "Keputusan {$validated['decision']} untuk {$submission->submission_code} tersimpan.");
    }

    public function generateShortLink(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $publicUrl = route('form.public.show', ['slug' => $form->slug]);
        try {
            $resp = Http::withHeader('X-SIYOTA-SERVICE-KEY', (string) config('yota.service_token'))
                ->timeout(5)
                ->post(config('yota.p_api_url').'/links', [
                    'target_url' => $publicUrl,
                    'slug' => $form->slug,
                    'title' => $form->title,
                    'workspace_type' => 'campaign',
                    'workspace_ref' => $form->code,
                ]);

            if ($resp->successful()) {
                $shortUrl = (string) $resp->json('short_url');
                $form->update(['short_url' => $shortUrl]);

                return back()->with('flash_success', "Short link otomatis dibuat di P: {$shortUrl}");
            }
        } catch (Throwable) {
            // Fallback gracefully when P service is not reachable locally
        }

        $fallback = 'https://p.siyota.or.id/'.$form->slug;
        $form->update(['short_url' => $fallback]);

        return back()->with('flash_success', "Short link terdaftar: {$fallback}");
    }

    public function exportCsv(Request $request, Form $form): StreamedResponse
    {
        abort_unless($request->user() !== null, 401);

        $submissions = $form->submissions()->withTrashed()->with(['currentStage', 'responses'])->get();

        return response()->streamDownload(function () use ($submissions): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Submission ID', 'Nama', 'Email', 'Tahap Saat Ini', 'Status', 'Waktu Submit', 'Ringkasan Jawaban']);
            foreach ($submissions as $sub) {
                $answers = $sub->responses->pluck('answers_json')->collapse()->all();
                fputcsv($out, [
                    $sub->submission_code,
                    $sub->submitter_name,
                    $sub->submitter_email,
                    $sub->currentStage?->name ?? '-',
                    $sub->status,
                    $sub->submitted_at?->toDateTimeString(),
                    json_encode($answers, JSON_UNESCAPED_UNICODE),
                ]);
            }
            fclose($out);
        }, "submissions-{$form->slug}.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportExcel(Request $request, Form $form, ExcelExportService $excel): BinaryFileResponse
    {
        abort_unless($request->user() !== null, 401);

        $path = $excel->buildFormWorkbook($form);

        return response()->download($path, "submissions-{$form->slug}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function downloadPdfBundle(Request $request, Submission $submission, SubmissionPdfBundleService $pdfService): BinaryFileResponse
    {
        abort_unless($request->user() !== null, 401);

        $bundlePath = $pdfService->generateBundle($submission);
        $filename = "{$submission->submission_code}-lengkap.pdf";
        $headers = [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ];

        if ($request->boolean('preview')) {
            return response()->file($bundlePath, array_merge($headers, [
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]));
        }

        return response()->download($bundlePath, $filename, $headers);
    }
}
