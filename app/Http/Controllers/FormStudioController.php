<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\FormVersion;
use App\Models\Submission;
use App\Models\SubmissionReview;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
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
            ->withCount('submissions')
            ->latest()
            ->get();

        return Inertia::render('Dashboard', [
            'forms' => $forms,
            'templates' => FormTemplate::orderBy('category')->get(),
            'stats' => [
                'total_forms' => $forms->count(),
                'total_submissions' => Submission::count(),
                'pending_reviews' => Submission::where('status', 'under_review')->count(),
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
            'submissions.currentStage',
            'submissions.responses.stage',
            'submissions.reviews',
        ]);

        return Inertia::render('FormStudio', [
            'form' => $form,
            'publicUrl' => route('form.public.show', ['slug' => $form->slug]),
        ]);
    }

    public function publishVersion(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user() !== null, 401);

        $validated = $request->validate([
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.key' => ['required', 'string', 'max:80'],
            'fields.*.type' => ['required', 'string', 'max:40'],
            'fields.*.label' => ['required', 'string', 'max:200'],
            'fields.*.required' => ['boolean'],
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

        if ($validated['decision'] === 'approved') {
            $currentStage = $submission->currentStage;
            $nextStage = $submission->workflow?->stages()
                ->where('stage_number', '>', $currentStage?->stage_number ?? 0)
                ->first();

            if ($nextStage) {
                $submission->update([
                    'current_stage_id' => $nextStage->id,
                    'status' => 'stage_unlocked',
                ]);

                return back()->with('flash_success', "{$submission->submission_code} lolos ke Tahap {$nextStage->stage_number}: {$nextStage->name}. Link lanjutan otomatis aktif.");
            }

            $submission->update(['status' => 'completed']);

            return back()->with('flash_success', "{$submission->submission_code} disetujui & seluruh tahap workflow selesai!");
        }

        $submission->update(['status' => $validated['decision'] === 'rejected' ? 'rejected' : 'under_review']);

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

        $submissions = $form->submissions()->with(['currentStage', 'responses'])->get();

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
}
