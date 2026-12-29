<?php

namespace App\Jobs;

use App\Mail\FormBroadcastMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendBroadcastEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    /** @var array<int, int> */
    public array $backoff = [15, 60, 180, 600];

    public function __construct(
        public string $recipientEmail,
        public string $mailSubject,
        public string $renderedBody,
        public string $organizerName = 'Yayasan Yota Wujudkan Asa',
        public ?string $trackingUrl = null,
        public ?string $continuationUrl = null,
    ) {}

    public function handle(): void
    {
        if (! filter_var($this->recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        Mail::to($this->recipientEmail)->send(new FormBroadcastMail(
            mailSubject: $this->mailSubject,
            renderedBody: $this->renderedBody,
            organizerName: $this->organizerName,
            trackingUrl: $this->trackingUrl,
            continuationUrl: $this->continuationUrl,
        ));

        Log::info('Broadcast email SIYOTA FORM terkirim', [
            'email' => $this->recipientEmail,
            'subject' => $this->mailSubject,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Broadcast email SIYOTA FORM gagal setelah seluruh percobaan ulang', [
            'email' => $this->recipientEmail,
            'subject' => $this->mailSubject,
            'error' => $exception?->getMessage(),
        ]);
    }
}
