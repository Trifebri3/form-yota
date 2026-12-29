<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan antrian email & job otomatis setiap menit (aman untuk CloudPanel cron tanpa Supervisor)
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=5')
    ->everyMinute()
    ->withoutOverlapping(2);

// Coba ulang otomatis email yang sempat gagal sementara (misal gangguan jaringan SMTP)
Schedule::command('queue:retry all')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Bersihkan log failed_jobs lebih dari 7 hari agar database tetap ringan
Schedule::command('queue:prune-failed --hours=168')
    ->daily();
