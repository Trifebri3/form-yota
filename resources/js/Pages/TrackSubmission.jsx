import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';

export default function TrackSubmission({
    lookupOnly = false,
    submission = null,
    form = null,
    timeline = [],
    responses = [],
    reviews = [],
    continuationUrl = null,
    deleteUrl = null,
}) {
    const { props } = usePage();
    const [code, setCode] = useState('');
    const [email, setEmail] = useState('');
    const [deleting, setDeleting] = useState(false);

    const handleLookup = (e) => {
        e.preventDefault();
        router.post('/track', { submission_code: code, submitter_email: email });
    };

    const handleSelfDelete = () => {
        if (!deleteUrl) return;
        if (!window.confirm('Apakah Anda yakin ingin menghapus data pengajuan ini secara permanen? Menghapus data berarti menarik persetujuan UU PDP.')) {
            return;
        }
        setDeleting(true);
        router.delete(deleteUrl, { onFinish: () => setDeleting(false) });
    };

    const statusBadge = {
        under_review: { label: 'Sedang Ditinjau', cls: 'bg-amber-50 text-amber-800 border-amber-200' },
        stage_unlocked: { label: 'Lolos · Tahap Lanjutan Terbuka', cls: 'bg-emerald-50 text-[#144D29] border-emerald-200' },
        completed: { label: 'Selesai & Diterima', cls: 'bg-[#144D29] text-[#BEF264] border-[#144D29]' },
        rejected: { label: 'Belum Dapat Dilanjutkan', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
    }[submission?.status] ?? { label: submission?.status ?? '-', cls: 'bg-slate-100 text-slate-700 border-slate-200' };

    return (
        <div className="min-h-screen bg-gradient-to-br from-[#F4F8F5] via-white to-[#EEF5F0] py-10 px-4 font-sans text-slate-800">
            <Head title={lookupOnly ? 'Lacak Status Pengajuan — SIYOTA FORM' : `Lacak ${submission?.submission_code} — SIYOTA FORM`} />

            <div className="max-w-3xl mx-auto space-y-6">
                {/* Brand Header */}
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <img src="/logo.png" alt="Yota Adiwidya Center" className="h-9 w-auto object-contain" />
                        <span className="h-6 w-px bg-slate-300" />
                        <div>
                            <p className="text-sm font-extrabold text-[#0D381E] tracking-tight leading-none">SIYOTA FORM</p>
                            <p className="text-[11px] text-slate-500 mt-0.5">Pelacakan Status &amp; Hak Data Pribadi</p>
                        </div>
                    </div>
                    <a href="https://siyota.or.id" className="text-xs font-semibold text-[#144D29] hover:underline">
                        siyota.or.id ↗
                    </a>
                </div>

                {props.flash?.success && (
                    <div className="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-[#144D29] font-semibold">
                        {props.flash.success}
                    </div>
                )}
                {props.flash?.error && (
                    <div className="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700 font-semibold">
                        {props.flash.error}
                    </div>
                )}

                {lookupOnly ? (
                    <div className="rounded-3xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
                        <div className="h-1.5 bg-gradient-to-r from-[#0D381E] via-[#144D29] to-[#BEF264]" />
                        <div className="p-6 sm:p-8 space-y-5">
                            <div>
                                <h1 className="text-xl font-extrabold text-[#0D381E]">Lacak Status Pengajuan Anda</h1>
                                <p className="text-xs sm:text-sm text-slate-500 mt-1">
                                    Masukkan Kode Pelacakan (Submission ID) dan alamat email yang Anda gunakan saat mengisi formulir.
                                </p>
                            </div>
                            <form onSubmit={handleLookup} className="space-y-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1">Submission ID *</label>
                                    <input
                                        type="text"
                                        required
                                        placeholder="Contoh: SIYOTA-VOL-DR27-0001"
                                        value={code}
                                        onChange={(e) => setCode(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-mono"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1">Email Terdaftar *</label>
                                    <input
                                        type="email"
                                        required
                                        placeholder="nama@email.com"
                                        value={email}
                                        onChange={(e) => setEmail(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                    />
                                </div>
                                <button type="submit" className="w-full py-3 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-sm font-bold transition">
                                    Lacak Status Sekarang →
                                </button>
                            </form>
                        </div>
                    </div>
                ) : (
                    <>
                        {/* Summary Card */}
                        <div className="rounded-3xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
                            <div className="h-1.5 bg-gradient-to-r from-[#0D381E] via-[#144D29] to-[#BEF264]" />
                            <div className="p-6 sm:p-8 space-y-5">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-[#144D29]">
                                            {form?.organization_scope || 'Yayasan Yota Wujudkan Asa'}
                                        </p>
                                        <h1 className="text-xl sm:text-2xl font-extrabold text-[#0D381E] mt-1">{form?.title}</h1>
                                        <p className="text-xs text-slate-500 mt-1">
                                            Pemohon: <strong className="text-slate-800">{submission.submitter_name}</strong> ({submission.submitter_email})
                                        </p>
                                    </div>
                                    <span className={`px-3 py-1.5 rounded-full text-xs font-bold border ${statusBadge.cls}`}>
                                        {statusBadge.label}
                                    </span>
                                </div>

                                <div className="grid sm:grid-cols-3 gap-3 bg-[#F6FAF7] border border-emerald-100 rounded-2xl p-4 text-xs">
                                    <div>
                                        <span className="text-slate-500 block">Kode Pelacakan</span>
                                        <span className="font-mono font-extrabold text-[#0D381E] text-sm">{submission.submission_code}</span>
                                    </div>
                                    <div>
                                        <span className="text-slate-500 block">Tahap Saat Ini</span>
                                        <span className="font-bold text-[#144D29]">{submission.current_stage_name}</span>
                                    </div>
                                    <div>
                                        <span className="text-slate-500 block">Terakhir Diperbarui</span>
                                        <span className="font-semibold text-slate-800">{submission.updated_at}</span>
                                    </div>
                                </div>

                                {continuationUrl && (
                                    <div className="rounded-2xl bg-[#0D381E] text-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <p className="text-xs font-bold text-[#BEF264] uppercase">Tahap Berikutnya Terbuka!</p>
                                            <p className="text-sm font-semibold mt-0.5">Silakan lengkapi isian untuk {submission.current_stage_name} tanpa mengisi ulang identitas.</p>
                                        </div>
                                        <a href={continuationUrl} className="shrink-0 px-4 py-2.5 rounded-xl bg-[#BEF264] text-[#0D381E] text-xs font-extrabold hover:bg-white transition text-center">
                                            Isi Tahap Lanjutan →
                                        </a>
                                    </div>
                                )}

                                {/* Package-Style Vertical Stepper Timeline */}
                                <div>
                                    <h2 className="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-4">
                                        Perjalanan Status Pengajuan
                                    </h2>
                                    <ol className="relative border-l-2 border-slate-200 ml-3 space-y-5">
                                        {timeline.map((step) => {
                                            const dotCls = step.state === 'done'
                                                ? 'bg-[#144D29] text-[#BEF264] border-[#144D29]'
                                                : step.state === 'current'
                                                    ? 'bg-[#BEF264] text-[#0D381E] border-[#144D29] ring-4 ring-[#BEF264]/40'
                                                    : step.state === 'rejected'
                                                        ? 'bg-rose-600 text-white border-rose-600'
                                                        : 'bg-white text-slate-400 border-slate-300';
                                            return (
                                                <li key={step.id} className="pl-6 relative">
                                                    <span className={`absolute -left-[13px] top-0.5 w-6 h-6 rounded-full border-2 flex items-center justify-center text-[10px] font-extrabold ${dotCls}`}>
                                                        {step.state === 'done' ? '✓' : step.stage_number}
                                                    </span>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <p className={`text-sm font-bold ${step.state === 'pending' ? 'text-slate-400' : 'text-[#0D381E]'}`}>
                                                            {step.name}
                                                        </p>
                                                        {step.state === 'current' && (
                                                            <span className="px-2 py-0.5 rounded-full bg-emerald-100 text-[#144D29] text-[10px] font-bold">
                                                                Posisi Saat Ini
                                                            </span>
                                                        )}
                                                    </div>
                                                    {step.description && (
                                                        <p className="text-xs text-slate-500 mt-0.5">{step.description}</p>
                                                    )}
                                                    {step.can_view_content ? (
                                                        <>
                                                            {step.content_html && (
                                                                <div
                                                                    className="mt-2.5 p-4 rounded-2xl bg-[#F6FAF7] border border-emerald-200/80 text-xs text-slate-700 leading-relaxed prose prose-sm max-w-none [&_img]:rounded-xl [&_img]:max-w-full [&_img]:my-2 [&_a]:text-[#144D29] [&_a]:underline"
                                                                    dangerouslySetInnerHTML={{ __html: step.content_html }}
                                                                />
                                                            )}
                                                            {(step.resources ?? []).length > 0 && (
                                                                <div className="mt-2.5 flex flex-wrap gap-2">
                                                                    {step.resources.map((res, rIdx) => (
                                                                        res.is_expired || !res.url ? (
                                                                            <span
                                                                                key={rIdx}
                                                                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 text-slate-500 border border-slate-200 text-xs font-semibold cursor-not-allowed"
                                                                            >
                                                                                <span>{res.label}</span>
                                                                                <span className="text-[10px] font-bold text-rose-600">(Kedaluwarsa)</span>
                                                                            </span>
                                                                        ) : (
                                                                            <a
                                                                                key={rIdx}
                                                                                href={res.url}
                                                                                target="_blank"
                                                                                rel="noopener noreferrer"
                                                                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-emerald-50 text-[#144D29] border border-emerald-200 text-xs font-bold shadow-2xs transition"
                                                                            >
                                                                                <span>{res.label}</span>
                                                                                {res.expires_at_label && (
                                                                                    <span className="text-[10px] font-normal text-slate-500">
                                                                                        (s.d. {res.expires_at_label})
                                                                                    </span>
                                                                                )}
                                                                                <span>↗</span>
                                                                            </a>
                                                                        )
                                                                    ))}
                                                                </div>
                                                            )}
                                                            {step.stage_form_url && (
                                                                <div className="mt-3 p-4 rounded-2xl bg-[#0D381E] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                                    <div>
                                                                        <p className="text-[10px] font-extrabold uppercase tracking-wider text-[#BEF264]">
                                                                            Formulir Tahap Ini Terbuka
                                                                        </p>
                                                                        <p className="text-xs font-semibold text-emerald-50 mt-0.5">
                                                                            {step.stage_form_submitted
                                                                                ? 'Anda sudah mengirim isian tahap ini. Klik tombol di kanan jika perlu melengkapi kembali.'
                                                                                : `Silakan isi formulir lanjutan untuk ${step.name} tanpa mengulang identitas.`}
                                                                        </p>
                                                                    </div>
                                                                    <a
                                                                        href={step.stage_form_url}
                                                                        className="px-4 py-2 rounded-xl bg-[#BEF264] hover:bg-[#d9f99d] text-[#0D381E] text-xs font-extrabold whitespace-nowrap text-center transition"
                                                                    >
                                                                        Isi Formulir Tahap Ini →
                                                                    </a>
                                                                </div>
                                                            )}
                                                            {!step.stage_form_url && step.has_fields && !step.stage_is_open && step.stage_closed_reason && (
                                                                <p className="mt-2 inline-block px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold">
                                                                    {step.stage_closed_reason}
                                                                </p>
                                                            )}
                                                            {!step.stage_form_url && step.has_fields && step.stage_form_submitted && (
                                                                <p className="mt-2 inline-block px-2.5 py-1 rounded-lg bg-emerald-50 text-[#144D29] text-[11px] font-bold">
                                                                    Formulir tahap ini telah dikirim.
                                                                </p>
                                                            )}
                                                        </>
                                                    ) : (
                                                        <p className="mt-1.5 text-[11px] text-slate-400 italic">
                                                            Konten &amp; formulir tahap ini bersifat privat (terbuka sesuai status kelolosan Anda).
                                                        </p>
                                                    )}
                                                </li>
                                            );
                                        })}
                                    </ol>
                                </div>

                                {reviews.length > 0 && (
                                    <div className="pt-4 border-t border-slate-100 space-y-2">
                                        <h3 className="text-xs font-extrabold uppercase tracking-wider text-slate-500">Catatan Reviewer</h3>
                                        {reviews.map((rv) => (
                                            <div key={rv.id} className="rounded-xl bg-slate-50 border border-slate-200/70 p-3 text-xs">
                                                <div className="flex items-center justify-between font-bold text-slate-800">
                                                    <span className="uppercase text-[#144D29]">{rv.decision}</span>
                                                    <span className="text-slate-400 font-normal">{rv.reviewed_at}</span>
                                                </div>
                                                {rv.notes && <p className="text-slate-600 mt-1">{rv.notes}</p>}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Salinan Jawaban */}
                        <div className="rounded-3xl bg-white border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-4">
                            <h2 className="text-sm font-extrabold text-[#0D381E]">Salinan Data yang Anda Kirimkan</h2>
                            {responses.map((resp) => (
                                <div key={resp.id} className="space-y-2">
                                    <p className="text-[11px] font-bold uppercase text-[#144D29]">{resp.stage_name} · {resp.submitted_at}</p>
                                    <div className="divide-y divide-slate-100 border border-slate-200/70 rounded-2xl overflow-hidden">
                                        {Object.entries(resp.answers ?? {}).map(([k, v]) => (
                                            <div key={k} className="px-4 py-2.5 grid sm:grid-cols-12 gap-1 text-xs bg-white">
                                                <span className="sm:col-span-5 text-slate-500 capitalize">{k.replace(/_/g, ' ')}</span>
                                                <span className="sm:col-span-7 font-semibold text-slate-900 break-words">
                                                    {typeof v === 'boolean' ? (v ? 'Ya / Disetujui' : 'Tidak')
                                                        : typeof v === 'string' && v.startsWith('http')
                                                            ? <a href={v} target="_blank" rel="noreferrer" className="text-[#144D29] underline">Lihat Tautan / Berkas ↗</a>
                                                            : String(v || '—')}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            ))}

                            {/* UU PDP Self-Delete Right */}
                            <div className="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <p className="text-[11px] text-slate-500">
                                    Sesuai <strong>UU No. 27 Tahun 2022 (UU PDP)</strong>, Anda berhak menghapus data pribadi Anda kapan saja. Menghapus berarti menarik persetujuan.
                                </p>
                                <button
                                    type="button"
                                    disabled={deleting}
                                    onClick={handleSelfDelete}
                                    className="shrink-0 px-4 py-2 rounded-xl border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold transition"
                                >
                                    {deleting ? 'Menghapus...' : 'Hapus Data Saya'}
                                </button>
                            </div>
                        </div>
                    </>
                )}

                <footer className="text-center text-[11px] text-slate-500 space-y-1 pt-2">
                    <p>Data Anda dilindungi sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
                    <p className="flex flex-wrap justify-center gap-3">
                        <span>&copy; {new Date().getFullYear()} Yayasan Yota Wujudkan Asa</span>
                        <a href="https://siyota.or.id/kebijakan-privasi" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">Kebijakan Privasi</a>
                        <a href="https://siyota.or.id/syarat-ketentuan" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">Ketentuan Penggunaan</a>
                        <a href="https://siyota.or.id" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">siyota.or.id</a>
                    </p>
                </footer>
            </div>
        </div>
    );
}
