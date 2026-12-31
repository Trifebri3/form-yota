<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        .header { background: #0D381E; color: #ffffff; padding: 18px 22px; border-bottom: 4px solid #BEF264; }
        .header .eyebrow { font-size: 9px; letter-spacing: 1.4px; text-transform: uppercase; color: #BEF264; font-weight: bold; }
        .header h1 { margin: 5px 0 0; font-size: 16px; }
        .meta { background: #F4F8F5; border: 1px solid #d1e7d8; padding: 10px 14px; margin: 14px 0; border-radius: 6px; }
        .meta table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 3px 6px; font-size: 10px; }
        h2 { font-size: 12px; text-transform: uppercase; color: #144D29; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin: 16px 0 8px; }
        table.answers { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.answers td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; font-size: 10px; word-wrap: break-word; overflow-wrap: break-word; }
        table.answers td.k { width: 34%; color: #475569; font-weight: bold; }
        table.answers a { color: #144D29; text-decoration: underline; word-break: break-all; }
        .img-card { margin: 12px 0; page-break-inside: avoid; border: 1px solid #e2e8f0; padding: 10px; border-radius: 6px; }
        .img-card img { max-width: 100%; max-height: 360px; display: block; margin-top: 6px; }
        .footer { margin-top: 20px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="eyebrow">SIYOTA FORM · DOKUMEN TERPADU (RINGKASAN + BERKAS LAMPIRAN)</div>
        <h1>{{ $form?->title ?? 'Formulir SIYOTA' }}</h1>
    </div>

    <div class="meta">
        <table>
            <tr>
                <td><strong>Submission ID:</strong> {{ $submission->submission_code }}</td>
                <td><strong>Status:</strong> {{ strtoupper($submission->status) }}</td>
            </tr>
            <tr>
                <td><strong>Nama Lengkap:</strong> {{ $submission->submitter_name }}</td>
                <td><strong>Email:</strong> {{ $submission->submitter_email }}</td>
            </tr>
            <tr>
                <td><strong>Tahap Saat Ini:</strong> {{ $submission->currentStage?->name ?? '-' }}</td>
                <td><strong>Waktu Submit:</strong> {{ optional($submission->submitted_at)->format('d M Y, H:i') }} WIB</td>
            </tr>
        </table>
    </div>

    @foreach($responses as $resp)
        <h2>Jawaban — {{ $resp->stage?->name ?? 'Pendaftaran Awal' }}</h2>
        <table class="answers">
            @foreach(($resp->answers_json ?? []) as $k => $v)
                <tr>
                    <td class="k">{{ ucwords(str_replace('_', ' ', (string) $k)) }}</td>
                    <td>
                        @if(is_bool($v))
                            {{ $v ? 'Disetujui (Ya)' : 'Tidak' }}
                        @elseif(is_array($v))
                            {{ implode(', ', $v) }}
                        @elseif(is_string($v) && \Illuminate\Support\Str::startsWith(trim($v), ['http://', 'https://', '/storage/']))
                            @php
                                $cleanUrl = \Illuminate\Support\Str::startsWith(trim($v), '/storage/') ? url(trim($v)) : trim($v);
                            @endphp
                            <a href="{{ $cleanUrl }}">{{ $cleanUrl }}</a>
                        @else
                            {{ $v ?: '—' }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endforeach

    @if(!empty($embeddedImages))
        <h2>Lampiran Foto / Gambar (Terkompresi)</h2>
        @foreach($embeddedImages as $img)
            <div class="img-card">
                <strong>{{ $img['label'] }}</strong>
                <img src="{{ $img['data_uri'] }}" alt="{{ $img['label'] }}">
            </div>
        @endforeach
    @endif

    @if(!empty($pdfAttachments))
        <h2>Lampiran Dokumen PDF Tergabung ({{ count($pdfAttachments) }} File)</h2>
        <ul>
            @foreach($pdfAttachments as $att)
                <li>{{ $att['label'] }} (digabung otomatis pada halaman-halaman berikutnya)</li>
            @endforeach
        </ul>
    @endif

    <div class="footer">
        Dokumen ini digabung &amp; dikompres otomatis oleh SIYOTA FORM (Yayasan Yota Wujudkan Asa) · Dilindungi UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.
    </div>
</body>
</html>
