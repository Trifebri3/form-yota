<?php

namespace App\Jobs;

use App\Mail\FormSubmissionNotificationMail;
use App\Models\Submission;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendFormNotificationEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    /** @var array<int, int> */
    public array $backoff = [15, 60, 180, 600];

    public function __construct(
        public string $submissionId,
        public string $eventType,
        public array $answers = [],
        public ?string $stageName = null,
        public ?string $notes = null,
        public ?string $trackingUrl = null,
        public ?string $continuationUrl = null,
    ) {}

    public static function dispatchReliable(
        Submission $submission,
        string $eventType,
        array $answers = [],
        ?string $stageName = null,
        ?string $notes = null,
        ?string $trackingUrl = null,
        ?string $continuationUrl = null,
    ): void {
        if (empty($submission->submitter_email) || ! filter_var($submission->submitter_email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            self::dispatch(
                submissionId: $submission->id,
                eventType: $eventType,
                answers: $answers,
                stageName: $stageName,
                notes: $notes,
                trackingUrl: $trackingUrl,
                continuationUrl: $continuationUrl,
            );
        } catch (Throwable $e) {
            Log::error('Gagal memasukkan email notifikasi ke antrian', [
                'submission_id' => $submission->id,
                'event_type' => $eventType,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function handle(): void
    {
        $submission = Submission::with('form')->find($this->submissionId);
        if (! $submission || empty($submission->submitter_email)) {
            return;
        }

        Mail::to($submission->submitter_email)->send(new FormSubmissionNotificationMail(
            submission: $submission,
            eventType: $this->eventType,
            answers: $this->answers,
            stageName: $this->stageName,
            notes: $this->notes,
            trackingUrl: $this->trackingUrl,
            continuationUrl: $this->continuationUrl,
        ));

        Log::info('Email notifikasi SIYOTA FORM terkirim', [
            'submission_code' => $submission->submission_code,
            'email' => $submission->submitter_email,
            'event_type' => $this->eventType,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Email notifikasi SIYOTA FORM gagal setelah seluruh percobaan ulang', [
            'submission_id' => $this->submissionId,
            'event_type' => $this->eventType,
            'error' => $exception?->getMessage(),
        ]);
    }
}
