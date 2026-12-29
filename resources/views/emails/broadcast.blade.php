<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#F4F7F4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#111F16;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #E2ECE4;">
        <tr>
            <td style="background:#0D381E;padding:22px 28px;color:#ffffff;">
                <p style="margin:0;font-size:11px;letter-spacing:0.08em;text-transform:uppercase;color:#BEF264;font-weight:700;">
                    SIYOTA FORM · Yayasan Yota Wujudkan Asa
                </p>
                <h1 style="margin:6px 0 0;font-size:19px;line-height:1.35;font-weight:800;color:#ffffff;">
                    {{ $mailSubject }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:26px 28px;font-size:14px;line-height:1.7;color:#1E293B;">
                {!! nl2br(e($renderedBody)) !!}

                @if(!empty($trackingUrl))
                    <div style="margin-top:24px;padding-top:18px;border-top:1px solid #E2ECE4;">
                        <a href="{{ $trackingUrl }}" style="display:inline-block;padding:11px 20px;background:#144D29;color:#ffffff;text-decoration:none;border-radius:10px;font-size:13px;font-weight:700;">
                            Buka Halaman Status &amp; Tracking
                        </a>
                        @if(!empty($continuationUrl))
                            <a href="{{ $continuationUrl }}" style="display:inline-block;margin-left:8px;padding:11px 20px;background:#E8F3EB;color:#0D381E;text-decoration:none;border-radius:10px;font-size:13px;font-weight:700;">
                                Buka Tahap Aktif
                            </a>
                        @endif
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td style="background:#FAFBF9;padding:16px 28px;border-top:1px solid #E2ECE4;font-size:12px;color:#64748B;">
                Pesan resmi dari <strong>{{ $organizerName }}</strong> melalui portal <strong>form.siyota.or.id</strong>.
            </td>
        </tr>
    </table>
</body>
</html>
