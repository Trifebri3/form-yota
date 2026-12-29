import React, { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import { Mail, Save, Send, Users } from 'lucide-react';

const DEFAULT_TEMPLATES = [
    {
        key: 'lolos',
        label: 'Template Lolos Seleksi',
        subject: 'Selamat! Anda Lolos ke Tahap Berikutnya — {program}',
        body: `Halo {nama},

Selamat! Pengajuan Anda dengan kode {kode} pada program {program} dinyatakan LOLOS ke tahap berikutnya ({tahap}).

Silakan buka halaman status atau tahap aktif Anda melalui tautan berikut untuk melihat informasi lengkap dan instruksi selanjutnya:
{link_lanjutan}

Terima kasih atas partisipasi dan komitmen Anda bersama Yayasan Yota Wujudkan Asa.`,
    },
    {
        key: 'tidak_lolos',
        label: 'Template Tidak Lolos Seleksi',
        subject: 'Pemberitahuan Hasil Seleksi — {program}',
        body: `Halo {nama},

Terima kasih telah berpartisipasi dan mengirimkan pengajuan ({kode}) pada program {program}.

Setelah melalui proses seleksi yang cermat, dengan berat hati kami informasikan bahwa pengajuan Anda belum dapat melanjutkan ke tahap berikutnya pada periode ini.

Kami sangat mengapresiasi semangat dan kontribusi Anda. Tetap terhubung bersama YOTA untuk kesempatan program, kelas gratis, dan kolaborasi berikutnya di https://siyota.or.id.

Salam hangat,
Tim Yayasan Yota Wujudkan Asa`,
    },
    {
        key: 'wawancara',
        label: 'Template Undangan Wawancara / Pembekalan',
        subject: 'Undangan Wawancara & Pembekalan — {program}',
        body: `Halo {nama},

Anda diundang untuk mengikuti sesi wawancara / pembekalan pada tahap {tahap} untuk program {program} (Kode: {kode}).

Jadwal: [Isi Hari, Tanggal, Jam WIB]
Tautan / Lokasi: [Isi Link Zoom atau Lokasi]

Detail lengkap dapat dilihat pada halaman tracking Anda:
{link_tracking}

Mohon hadir tepat waktu. Terima kasih.`,
    },
    {
        key: 'pengumuman',
        label: 'Template Pengumuman Umum',
        subject: 'Informasi Terbaru — {program}',
        body: `Halo {nama},

Berikut kami sampaikan pembaruan informasi terkait program {program} (Kode Pengajuan: {kode}):

[Tulis isi pengumuman di sini]

Pantau perkembangan pengajuan Anda kapan saja di:
{link_tracking}

Salam,
Yayasan Yota Wujudkan Asa`,
    },
];

const VARIABLES = [
    { token: '{nama}', desc: 'Nama peserta' },
    { token: '{kode}', desc: 'Kode pengajuan' },
    { token: '{tahap}', desc: 'Tahap aktif' },
    { token: '{program}', desc: 'Nama formulir' },
    { token: '{link_tracking}', desc: 'Link tracking' },
    { token: '{link_lanjutan}', desc: 'Link tahap aktif' },
];

export default function BroadcastEmailPanel({ form, stages = [], submissions = [] }) {
    const savedTemplates = form.settings_json?.email_templates;
    const initialTemplates = Array.isArray(savedTemplates) && savedTemplates.length > 0
        ? savedTemplates
        : DEFAULT_TEMPLATES;

    const [templates, setTemplates] = useState(initialTemplates);
    const [activeTemplateKey, setActiveTemplateKey] = useState(initialTemplates[0].key);
    const [audience, setAudience] = useState('passed');
    const [stageId, setStageId] = useState(stages[0]?.id ?? '');
    const [customEmails, setCustomEmails] = useState('');
    const [subject, setSubject] = useState(initialTemplates[0].subject);
    const [body, setBody] = useState(initialTemplates[0].body);
    const [sending, setSending] = useState(false);

    const activeSubmissions = useMemo(
        () => (submissions ?? []).filter((s) => !s.deleted_at),
        [submissions]
    );

    const recipientCount = useMemo(() => {
        if (audience === 'custom') {
            return customEmails
                .split(/[\s,;]+/)
                .map((e) => e.trim())
                .filter((e) => e.includes('@')).length;
        }
        if (audience === 'passed') {
            return activeSubmissions.filter((s) => ['stage_unlocked', 'completed'].includes(s.status)).length;
        }
        if (audience === 'rejected') {
            return activeSubmissions.filter((s) => s.status === 'rejected').length;
        }
        if (audience === 'under_review') {
            return activeSubmissions.filter((s) => s.status === 'under_review').length;
        }
        if (audience === 'stage') {
            return activeSubmissions.filter((s) => s.current_stage_id === stageId).length;
        }
        return activeSubmissions.length;
    }, [audience, activeSubmissions, stageId, customEmails]);

    const selectTemplate = (tpl) => {
        setActiveTemplateKey(tpl.key);
        setSubject(tpl.subject);
        setBody(tpl.body);
        if (tpl.key === 'lolos') setAudience('passed');
        if (tpl.key === 'tidak_lolos') setAudience('rejected');
    };

    const insertVar = (token) => {
        setBody((prev) => `${prev}${prev.endsWith(' ') || prev.endsWith('\n') || prev === '' ? '' : ' '}${token}`);
    };

    const saveCurrentTemplate = () => {
        const updated = templates.map((t) => (
            t.key === activeTemplateKey ? { ...t, subject, body } : t
        ));
        setTemplates(updated);
        router.post(`/studio/${form.id}/email-templates`, { templates: updated }, { preserveScroll: true });
    };

    const handleSend = (e) => {
        e.preventDefault();
        if (recipientCount === 0) {
            window.alert('Tidak ada penerima yang cocok dengan target yang dipilih.');
            return;
        }
        const ok = window.confirm(`Kirim email serentak ke ${recipientCount} penerima melalui antrian otomatis?`);
        if (!ok) return;

        setSending(true);
        router.post(`/studio/${form.id}/broadcast-email`, {
            audience,
            stage_id: audience === 'stage' ? stageId : null,
            custom_emails: audience === 'custom' ? customEmails : null,
            subject,
            body,
        }, {
            preserveScroll: true,
            onFinish: () => setSending(false),
        });
    };

    const logs = form.settings_json?.broadcast_logs ?? [];

    return (
        <div className="max-w-4xl mx-auto space-y-6">
            <div className="rounded-2xl bg-white border border-slate-200 p-6 space-y-5 shadow-2xs">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 className="text-lg font-extrabold text-[#0D381E] flex items-center gap-2">
                            <Mail className="w-5 h-5 text-[#144D29]" /> Kirim Email Serentak &amp; Template Pesan
                        </h2>
                        <p className="text-xs text-slate-500 mt-0.5">
                            Kirim pengumuman atau hasil seleksi ke banyak peserta sekaligus melalui antrian email otomatis (jeda 2 detik per penerima agar aman dari batas SMTP).
                        </p>
                    </div>
                    <span className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-extrabold text-[#144D29]">
                        <Users className="w-3.5 h-3.5" /> Target: {recipientCount} penerima
                    </span>
                </div>

                {/* Pilihan Preset Template */}
                <div className="space-y-2">
                    <label className="block text-xs font-bold text-slate-700">1. Pilih Template Pesan</label>
                    <div className="flex flex-wrap gap-2">
                        {templates.map((tpl) => (
                            <button
                                key={tpl.key}
                                type="button"
                                onClick={() => selectTemplate(tpl)}
                                className={`px-3.5 py-2 rounded-xl text-xs font-bold border transition ${
                                    activeTemplateKey === tpl.key
                                        ? 'bg-[#144D29] text-white border-[#144D29]'
                                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-[#144D29]/50'
                                }`}
                            >
                                {tpl.label}
                            </button>
                        ))}
                    </div>
                </div>

                <form onSubmit={handleSend} className="space-y-4">
                    {/* Target Penerima */}
                    <div className="grid sm:grid-cols-2 gap-3.5 p-4 rounded-xl bg-[#F6FAF7] border border-emerald-100">
                        <div>
                            <label className="block text-xs font-bold text-[#0D381E] mb-1">2. Target Penerima</label>
                            <select
                                value={audience}
                                onChange={(e) => setAudience(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold"
                            >
                                <option value="passed">Khusus Peserta LOLOS ({activeSubmissions.filter((s) => ['stage_unlocked', 'completed'].includes(s.status)).length})</option>
                                <option value="rejected">Khusus Peserta TIDAK LOLOS ({activeSubmissions.filter((s) => s.status === 'rejected').length})</option>
                                <option value="under_review">Khusus Sedang Ditinjau ({activeSubmissions.filter((s) => s.status === 'under_review').length})</option>
                                <option value="all">Semua Peserta Aktif ({activeSubmissions.length})</option>
                                <option value="stage">Peserta di Tahap Tertentu</option>
                                <option value="custom">Daftar Email Manual (Custom)</option>
                            </select>
                        </div>

                        {audience === 'stage' && (
                            <div>
                                <label className="block text-xs font-bold text-[#0D381E] mb-1">Pilih Tahap</label>
                                <select
                                    value={stageId}
                                    onChange={(e) => setStageId(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold"
                                >
                                    {stages.map((st) => (
                                        <option key={st.id} value={st.id}>
                                            Tahap 0{st.stage_number} — {st.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        {audience === 'custom' && (
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-[#0D381E] mb-1">Daftar Email Tujuan (pisah koma atau baris baru)</label>
                                <textarea
                                    rows={2}
                                    value={customEmails}
                                    onChange={(e) => setCustomEmails(e.target.value)}
                                    placeholder="budi@gmail.com, ani@gmail.com"
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono"
                                />
                            </div>
                        )}
                    </div>

                    {/* Subjek Email */}
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">3. Subjek Email</label>
                        <input
                            type="text"
                            value={subject}
                            onChange={(e) => setSubject(e.target.value)}
                            required
                            className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold"
                        />
                    </div>

                    {/* Isi Pesan + Variabel Dinamis */}
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <label className="text-xs font-bold text-slate-700">4. Isi Pesan (Otomatis Personalisasi per Peserta)</label>
                            <div className="flex flex-wrap gap-1">
                                {VARIABLES.map((v) => (
                                    <button
                                        key={v.token}
                                        type="button"
                                        onClick={() => insertVar(v.token)}
                                        title={v.desc}
                                        className="px-2 py-0.5 rounded bg-slate-100 hover:bg-emerald-100 text-[10px] font-mono font-bold text-[#144D29]"
                                    >
                                        {v.token}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <textarea
                            rows={9}
                            value={body}
                            onChange={(e) => setBody(e.target.value)}
                            required
                            className="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm leading-relaxed"
                        />
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={saveCurrentTemplate}
                            className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold"
                        >
                            <Save className="w-4 h-4" /> Simpan Perubahan Template Ini
                        </button>

                        <button
                            type="submit"
                            disabled={sending || recipientCount === 0}
                            className="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-xs font-bold disabled:opacity-50"
                        >
                            <Send className="w-4 h-4" /> {sending ? 'Memasukkan ke Antrian...' : `Kirim Serentak ke ${recipientCount} Penerima`}
                        </button>
                    </div>
                </form>
            </div>

            {/* Riwayat Pengiriman Broadcast */}
            {logs.length > 0 && (
                <div className="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                    <h3 className="text-xs font-extrabold uppercase tracking-wider text-slate-500">Riwayat Pengiriman Email Serentak</h3>
                    <div className="divide-y divide-slate-100">
                        {logs.map((log, idx) => (
                            <div key={idx} className="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    <p className="font-bold text-slate-900">{log.subject}</p>
                                    <p className="text-[11px] text-slate-500">
                                        Target: {log.audience} · Oleh: {log.sender} · {log.sent_at}
                                    </p>
                                </div>
                                <span className="px-2.5 py-1 rounded-full bg-emerald-50 text-[#144D29] font-bold text-[11px]">
                                    {log.count} email masuk antrian
                                </span>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
