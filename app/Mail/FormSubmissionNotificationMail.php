<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FormSubmissionNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $answers
     */
    public function __construct(
        public Submission $submission,
        public string $eventType = 'submitted', // submitted | stage_advanced | completed | rejected
        public array $answers = [],
        public ?string $stageName = null,
        public ?string $notes = null,
        public ?string $trackingUrl = null,
        public ?string $continuationUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        $formTitle = $this->submission->form?->title ?? 'SIYOTA Form';
        $code = $this->submission->submission_code;

        $subject = match ($this->eventType) {
            'stage_advanced' => "[{$code}] Selamat! Anda Lolos ke Tahap Berikutnya — {$formTitle}",
            'completed' => "[{$code}] Pengajuan Selesai & Diterima — {$formTitle}",
            'rejected' => "[{$code}] Pembaruan Status Pengajuan — {$formTitle}",
            default => "[{$code}] Salinan Jawaban & Link Tracking — {$formTitle}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.form-submission');
    }
}
