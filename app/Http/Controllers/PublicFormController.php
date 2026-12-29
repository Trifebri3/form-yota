<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\Submission;
use App\Models\SubmissionResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicFormController extends Controller
{
    public function show(string $slug): Response
    {
        $form = Form::where('slug', $slug)
            ->with(['latestVersion', 'workflow.stages'])
            ->firstOrFail();

        return Inertia::render('PublicForm', [
            'mode' => 'initial',
            'form' => $form,
            'version' => $form->latestVersion,
            'stage' => $form->workflow?->stages->first(),
            'submission' => null,
        ]);
    }

    public function submit(Request $request, string $slug): RedirectResponse
    {
        $form = Form::where('slug', $slug)->with(['latestVersion', 'workflow.stages'])->firstOrFail();
        $version = $form->latestVersion;
        abort_unless($version !== null, 404);

        $validated = $request->validate([
            'submitter_name' => ['required', 'string', 'max:150'],
            'submitter_email' => ['required', 'email', 'max:190'],
            'answers' => ['required', 'array'],
        ]);

        // Simpan file upload (jika ada field bertipe file seperti Surat Permohonan, CV, Motivation Letter)
        $processedAnswers = $validated['answers'];
        foreach ($request->file('answers', []) as $fieldKey => $uploadedFile) {
            if ($uploadedFile && $uploadedFile->isValid()) {
                $storedPath = $uploadedFile->store('form-uploads/' . $form->slug, 'public');
                $processedAnswers[$fieldKey] = asset('storage/' . $storedPath);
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
            'submitter_name' => $validated['submitter_name'],
            'submitter_email' => strtolower(trim($validated['submitter_email'])),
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

        return back()
            ->with('submission_code', $submissionCode)
            ->with('flash_success', "Pendaftaran berhasil diterima! Simpan Submission ID Anda: {$submissionCode}");
    }

    public function showContinuation(string $submissionCode, string $token): Response
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->with(['form.workflow.stages', 'currentStage', 'responses'])
            ->firstOrFail();

        return Inertia::render('PublicForm', [
            'mode' => 'continuation',
            'form' => $submission->form,
            'version' => null,
            'stage' => $submission->currentStage,
            'submission' => [
                'submission_code' => $submission->submission_code,
                'submitter_name' => $submission->submitter_name,
                'submitter_email' => $submission->submitter_email,
                'status' => $submission->status,
                'access_token' => $submission->access_token,
            ],
        ]);
    }

    public function submitContinuation(Request $request, string $submissionCode, string $token): RedirectResponse
    {
        $submission = Submission::where('submission_code', $submissionCode)
            ->where('access_token', $token)
            ->with('currentStage')
            ->firstOrFail();

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        SubmissionResponse::create([
            'submission_id' => $submission->id,
            'stage_id' => $submission->current_stage_id,
            'answers_json' => $validated['answers'],
            'submitted_at' => now(),
        ]);

        $submission->update(['status' => 'under_review']);

        return back()
            ->with('submission_code', $submission->submission_code)
            ->with('flash_success', "Jawaban {$submission->currentStage?->name} untuk {$submission->submission_code} berhasil dikirim!");
    }
}
