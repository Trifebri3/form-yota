<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi SIYOTA FORM</title>
</head>
<body style="margin:0;padding:24px;background:#F4F6F3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1e293b;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:#0D381E;color:#ffffff;padding:24px 28px;border-bottom:4px solid #BEF264;">
            <p style="margin:0;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#BEF264;font-weight:700;">
                SIYOTA FORM · Yayasan Yota Wujudkan Asa
            </p>
            <h1 style="margin:8px 0 0;font-size:20px;line-height:1.3;">
                {{ $submission->form?->title ?? 'Formulir SIYOTA' }}
            </h1>
        </div>

        <div style="padding:24px 28px;font-size:14px;line-height:1.6;">
            <p style="margin-top:0;">Halo <strong>{{ $submission->submitter_name }}</strong>,</p>

            @if($eventType === 'stage_advanced')
                <p>Selamat! Pengajuan Anda telah diverifikasi dan <strong>lolos ke tahap berikutnya</strong>: <strong>{{ $stageName }}</strong>.</p>
                @if($notes)
                    <p style="background:#F2F7F3;border-left:4px solid #144D29;padding:10px 14px;border-radius:8px;font-size:13px;">
                        <strong>Catatan Reviewer:</strong> {{ $notes }}
                    </p>
                @endif
                @if($continuationUrl)
                    <p style="margin:20px 0;">
                        <a href="{{ $continuationUrl }}" style="display:inline-block;background:#144D29;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:12px;font-weight:700;font-size:13px;">
                            Lanjutkan Pengisian Tahap Berikutnya →
                        </a>
                    </p>
                @endif
            @elseif($eventType === 'completed')
                <p>Selamat! Seluruh tahapan pengajuan Anda telah <strong>selesai dan diterima</strong>.</p>
                @if($notes)
                    <p style="background:#F2F7F3;border-left:4px solid #144D29;padding:10px 14px;border-radius:8px;font-size:13px;">
                        <strong>Catatan:</strong> {{ $notes }}
                    </p>
                @endif
            @elseif($eventType === 'rejected')
                <p>Terima kasih telah berpartisipasi. Saat ini pengajuan Anda belum dapat melanjutkan ke tahap berikutnya.</p>
                @if($notes)
                    <p style="background:#FEF2F2;border-left:4px solid #DC2626;padding:10px 14px;border-radius:8px;font-size:13px;">
                        <strong>Catatan:</strong> {{ $notes }}
                    </p>
                @endif
            @else
                <p>Terima kasih! Jawaban formulir Anda telah berhasil kami terima. Berikut salinan jawaban serta <strong>tautan pelacakan pribadi</strong> Anda.</p>
            @endif

            <div style="background:#F8FAF7;border:1px solid #d1e7d8;border-radius:14px;padding:14px 18px;margin:18px 0;">
                <p style="margin:0;font-size:11px;text-transform:uppercase;color:#144D29;font-weight:700;">Kode Pelacakan (Submission ID)</p>
                <p style="margin:4px 0 0;font-size:18px;font-weight:800;font-family:monospace;color:#0D381E;">{{ $submission->submission_code }}</p>
            </div>

            @if($trackingUrl)
                <p style="margin:18px 0;">
                    <a href="{{ $trackingUrl }}" style="display:inline-block;background:#BEF264;color:#0D381E;text-decoration:none;padding:11px 20px;border-radius:12px;font-weight:800;font-size:13px;">
                        📦 Lacak Status Pengajuan &amp; Kelola Data Anda →
                    </a>
                </p>
            @endif

            @if(!empty($answers))
                <h3 style="margin:22px 0 10px;font-size:13px;text-transform:uppercase;letter-spacing:0.8px;color:#0D381E;">Salinan Jawaban Anda</h3>
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    @foreach($answers as $k => $v)
                        <tr>
                            <td style="padding:7px 8px;border-bottom:1px solid #f1f5f9;color:#64748b;width:42%;vertical-align:top;">
                                {{ ucwords(str_replace('_', ' ', (string) $k)) }}
                            </td>
                            <td style="padding:7px 8px;border-bottom:1px solid #f1f5f9;color:#0f172a;font-weight:600;vertical-align:top;">
                                @if(is_bool($v))
                                    {{ $v ? 'Disetujui (Ya)' : 'Tidak' }}
                                @elseif(is_array($v))
                                    {{ implode(', ', $v) }}
                                @elseif(is_string($v) && str_starts_with($v, 'http'))
                                    <a href="{{ $v }}" style="color:#144D29;">Lihat Tautan / Berkas ↗</a>
                                @else
                                    {{ $v ?: '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <p style="margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;">
                Data pribadi Anda dilindungi sesuai <strong>UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)</strong>. Melalui tautan pelacakan pribadi di atas, Anda dapat melihat data Anda atau menghapusnya kapan saja.<br>
                &copy; {{ date('Y') }} Yayasan Yota Wujudkan Asa · <a href="https://siyota.or.id/kebijakan-privasi" style="color:#144D29;">Kebijakan Privasi</a> · <a href="https://siyota.or.id/syarat-ketentuan" style="color:#144D29;">Ketentuan Penggunaan</a>
            </p>
        </div>
    </div>
</body>
</html>
