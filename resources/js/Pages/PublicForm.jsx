import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';

export default function PublicForm({
    mode = 'initial',
    form,
    version,
    stage,
    submission,
    availability = { accepting: true, reason: null, remaining: null },
    trackLookupUrl = '/track',
    initialDraft = null,
}) {
    const { props } = usePage();
    const fields = mode === 'continuation' ? (stage?.fields_json ?? []) : (version?.fields_json ?? []);
    const settings = form?.settings_json ?? {};
    const showSidebarInfo = settings.show_sidebar_info !== false;
    const organizerName = form?.organization_scope || 'Yayasan Yota Wujudkan Asa';

    const draftTokenKey = `siyota_form_draft_token_${form.slug}`;
    const receiptStorageKey = `siyota_form_receipt_${form.slug}`;

    const [draftToken, setDraftToken] = useState(() => {
        if (initialDraft?.draft_token) return initialDraft.draft_token;
        try {
            const existing = window.localStorage.getItem(draftTokenKey);
            if (existing) return existing;
            const generated = 'dft_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
            window.localStorage.setItem(draftTokenKey, generated);
            return generated;
        } catch {
            return 'dft_' + Math.random().toString(36).slice(2);
        }
    });

    const [name, setName] = useState(initialDraft?.submitter_name || submission?.submitter_name || '');
    const [email, setEmail] = useState(initialDraft?.submitter_email || submission?.submitter_email || '');
    const [answers, setAnswers] = useState(initialDraft?.answers ?? {});
    const [currentSegment, setCurrentSegment] = useState(initialDraft?.current_segment ?? 0);
    const [pdpConsent, setPdpConsent] = useState(false);
    const [showPdpNotice, setShowPdpNotice] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [savingDraft, setSavingDraft] = useState(false);
    const [savedDraftInfo, setSavedDraftInfo] = useState(null);
    const [deviceReceipt, setDeviceReceipt] = useState(null);
    const silentTimerRef = useRef(null);

    useEffect(() => {
        try {
            const raw = window.localStorage.getItem(receiptStorageKey);
            if (raw) setDeviceReceipt(JSON.parse(raw));
        } catch {}
    }, [receiptStorageKey]);

    useEffect(() => {
        if (props.flash?.submission_code && props.flash?.tracking_url) {
            const receipt = {
                name: props.flash?.submitter_name_saved || name || 'Peserta',
                code: props.flash.submission_code,
                trackingUrl: props.flash.tracking_url,
                time: new Date().toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }) + ' WIB',
            };
            setDeviceReceipt(receipt);
            try {
                window.localStorage.setItem(receiptStorageKey, JSON.stringify(receipt));
                window.localStorage.removeItem(draftTokenKey);
            } catch {}
        }
    }, [props.flash?.submission_code, props.flash?.tracking_url]);

    const isFieldVisible = (field) => {
        if (!field.show_if) return true;
        return answers[field.show_if.field] === field.show_if.equals;
    };

    const visibleFields = useMemo(() => fields.filter(isFieldVisible), [fields, answers]);

    // Bangun daftar segmen otomatis berdasarkan field bertipe "section"
    const segments = useMemo(() => {
        const hasSections = visibleFields.some((f) => f.type === 'section');
        if (!hasSections) {
            return [{ title: 'Formulir', description: null, help_url: null, help_label: null, fields: visibleFields }];
        }
        const list = [];
        let current = null;
        visibleFields.forEach((f) => {
            if (f.type === 'section') {
                current = {
                    title: f.label,
                    description: f.description || null,
                    help_url: f.help_url || null,
                    help_label: f.help_label || null,
                    fields: [],
                };
                list.push(current);
            } else {
                if (!current) {
                    current = { title: 'Bagian 1', description: null, help_url: null, help_label: null, fields: [] };
                    list.push(current);
                }
                current.fields.push(f);
            }
        });
        return list.length > 0 ? list : [{ title: 'Formulir', description: null, fields: visibleFields }];
    }, [visibleFields]);

    const safeSegmentIdx = Math.min(currentSegment, Math.max(0, segments.length - 1));
    const activeSegment = segments[safeSegmentIdx];
    const isMultiSegment = segments.length > 1;
    const isLastSegment = safeSegmentIdx === segments.length - 1;

    // Hitung progress pengisian untuk silent auto-draft & admin monitor
    const progressPercent = useMemo(() => {
        const fillable = visibleFields.filter((f) => f.type !== 'section');
        const total = fillable.length + (mode === 'initial' ? 2 : 0);
        if (total <= 0) return 0;
        let filled = 0;
        if (mode === 'initial') {
            if (name.trim()) filled++;
            if (email.trim()) filled++;
        }
        fillable.forEach((f) => {
            const v = answers[f.key];
            if (v !== undefined && v !== null && v !== '' && v !== false) filled++;
        });
        return Math.min(100, Math.round((filled / total) * 100));
    }, [visibleFields, name, email, answers, mode]);

    // Filter hanya nilai non-File untuk JSON draft
    const serializableAnswers = () => {
        const out = {};
        Object.entries(answers).forEach(([k, v]) => {
            if (typeof File !== 'undefined' && v instanceof File) {
                out[k] = `[File dipilih: ${v.name}]`;
            } else {
                out[k] = v;
            }
        });
        return out;
    };

    const sendDraftRequest = async (isSilent) => {
        if (mode !== 'initial' || !availability.accepting) return null;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(`/f/${form.slug}/draft`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    draft_token: draftToken,
                    submitter_name: name || null,
                    submitter_email: email || null,
                    answers: serializableAnswers(),
                    current_segment: safeSegmentIdx,
                    progress_percent: progressPercent,
                    is_silent: isSilent,
                }),
            });
            if (res.ok) {
                const data = await res.json();
                if (data.draft_token) setDraftToken(data.draft_token);
                return data;
            }
        } catch {}
        return null;
    };

    // 7. SILENT BACKGROUND AUTO-DRAFT (Tanpa diketahui user, debounce 2.5 detik)
    useEffect(() => {
        if (mode !== 'initial' || !availability.accepting) return;
        const hasAnyInput = name.trim() !== '' || email.trim() !== '' || Object.keys(answers).length > 0;
        if (!hasAnyInput) return;

        if (silentTimerRef.current) clearTimeout(silentTimerRef.current);
        silentTimerRef.current = setTimeout(() => {
            sendDraftRequest(true);
        }, 2500);

        return () => {
            if (silentTimerRef.current) clearTimeout(silentTimerRef.current);
        };
    }, [name, email, answers, safeSegmentIdx]);

    // 8. EXPLICIT USER "SIMPAN DRAFT"
    const handleExplicitSaveDraft = async () => {
        setSavingDraft(true);
        const data = await sendDraftRequest(false);
        setSavingDraft(false);
        if (data?.resume_url) {
            setSavedDraftInfo({
                url: data.resume_url,
                savedAt: data.saved_at,
            });
        }
    };

    const collectedLabels = [
        'nama lengkap',
        'email',
        ...visibleFields
            .filter((f) => f.type !== 'section' && f.type !== 'agreement')
            .map((f) => f.label.replace(/^\d+\.\s*/, '').toLowerCase()),
    ].slice(0, 8);

    const missingRequiredCount = (() => {
        let count = 0;
        if (mode === 'initial') {
            if (!name.trim()) count++;
            if (!email.trim()) count++;
        }
        visibleFields.forEach((f) => {
            if (!f.required || f.type === 'section') return;
            const val = answers[f.key];
            if (f.type === 'agreement' || f.type === 'file') {
                if (!val) count++;
            } else if (!val || String(val).trim() === '') {
                count++;
            }
        });
        return count;
    })();

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!availability.accepting) return;
        if (isMultiSegment && !isLastSegment) {
            setCurrentSegment((s) => Math.min(segments.length - 1, s + 1));
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        if (mode === 'initial' && !pdpConsent) {
            setShowPdpNotice(true);
            return;
        }

        setSubmitting(true);
        const url = mode === 'continuation'
            ? `/s/${submission.submission_code}/${submission.access_token}`
            : `/f/${form.slug}`;

        const payload = mode === 'continuation'
            ? { answers }
            : { submitter_name: name, submitter_email: email, answers, pdp_consent: pdpConsent ? 1 : 0, draft_token: draftToken };

        router.post(url, payload, {
            forceFormData: true,
            onFinish: () => setSubmitting(false),
        });
    };

    const InfoPanel = (
        <aside className="space-y-6 lg:sticky lg:top-8">
            <div className="hidden lg:block space-y-4">
                <div className="flex items-center gap-3">
                    <img src="/logo.png" alt="Yota Adiwidya Center" className="h-9 w-auto object-contain" />
                    <span className="h-6 w-px bg-slate-300" />
                    <span className="text-xl font-black tracking-tight text-[#0D381E]">
                        SIYOTA<span className="text-[#16A34A]">form</span>
                    </span>
                </div>
                <div className="h-1.5 w-14 rounded-full bg-gradient-to-r from-[#0D381E] via-[#144D29] to-[#BEF264]" />
            </div>

            <div className="space-y-3">
                {settings.banner_url && (
                    <div className="hidden lg:block rounded-2xl overflow-hidden border border-slate-200/80 shadow-sm bg-[#0D381E]">
                        <img src={settings.banner_url} alt={form.title} className="w-full aspect-[16/9] object-cover" />
                    </div>
                )}
                <h1 className="hidden lg:block text-2xl sm:text-3xl lg:text-[34px] font-extrabold text-[#0D381E] tracking-tight leading-[1.18]">
                    {form.title}
                </h1>
                {form.description && (
                    <div className="space-y-1">
                        <p className="lg:hidden text-[11px] font-bold uppercase tracking-wider text-slate-400">Informasi Formulir</p>
                        <p className="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                            {form.description}
                        </p>
                    </div>
                )}
            </div>

            <div className="space-y-3 pt-2">
                <div className="flex items-start gap-3 p-3.5 rounded-2xl bg-white/80 border border-slate-200/80 shadow-2xs">
                    <span className="w-9 h-9 rounded-xl bg-emerald-50 text-[#144D29] flex items-center justify-center shrink-0 text-xs font-extrabold">
                        YT
                    </span>
                    <div className="text-xs">
                        <p className="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Penyelenggara</p>
                        <p className="font-bold text-slate-800 mt-0.5">{organizerName}</p>
                        {form.project_scope && <p className="text-slate-500">{form.project_scope}</p>}
                    </div>
                </div>

                {stage && (
                    <div className="flex items-start gap-3 p-3.5 rounded-2xl bg-white/80 border border-slate-200/80 shadow-2xs">
                        <span className="w-9 h-9 rounded-xl bg-lime-100 text-[#0D381E] flex items-center justify-center shrink-0 text-xs font-extrabold">
                            01
                        </span>
                        <div className="text-xs">
                            <p className="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Tahap Aktif</p>
                            <p className="font-bold text-[#144D29] mt-0.5">{stage.name}</p>
                            {stage.description && <p className="text-slate-500 mt-0.5">{stage.description}</p>}
                        </div>
                    </div>
                )}

                {(availability.remaining !== null || settings.closes_at || settings.contact_info) && (
                    <div className="p-3.5 rounded-2xl bg-[#F2F7F3] border border-emerald-200/70 text-xs space-y-1.5 text-slate-700">
                        {availability.remaining !== null && (
                            <p>Kuota tersisa: <strong className="text-[#144D29]">{availability.remaining}</strong> dari {settings.max_submissions} pengisian</p>
                        )}
                        {settings.closes_at && (
                            <p>Batas pengisian: <strong>{new Date(settings.closes_at).toLocaleString('id-ID')} WIB</strong></p>
                        )}
                        {settings.contact_info && (
                            <p>Informasi: <strong>{settings.contact_info}</strong></p>
                        )}
                    </div>
                )}

                <a
                    href={trackLookupUrl}
                    className="flex items-center justify-between gap-2 p-3.5 rounded-2xl bg-white hover:bg-[#F2F7F3] border border-slate-200 hover:border-[#144D29]/40 text-xs font-bold text-[#144D29] transition"
                >
                    <span>Sudah mengirim? Lacak status pengajuan Anda</span>
                    <span>→</span>
                </a>
            </div>
        </aside>
    );

    return (
        <div className="min-h-screen bg-gradient-to-br from-[#F4F8F5] via-white to-[#EDF5F0] py-8 sm:py-12 px-4 sm:px-6 font-sans text-slate-800">
            <Head title={`${form.title} — SIYOTA FORM`} />

            <div className={`${showSidebarInfo ? 'max-w-6xl' : 'max-w-2xl'} mx-auto`}>
                {showSidebarInfo && (
                    <div className="lg:hidden mb-5 flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <img src="/logo.png" alt="Yota Adiwidya Center" className="h-7 w-auto object-contain" />
                            <span className="text-base font-black text-[#0D381E]">
                                SIYOTA<span className="text-[#16A34A]">form</span>
                            </span>
                        </div>
                        <a href={trackLookupUrl} className="text-xs font-bold text-[#144D29] underline">
                            Lacak Status
                        </a>
                    </div>
                )}

                <div className={showSidebarInfo ? 'grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start' : 'space-y-6'}>
                    {/* Desktop Sidebar Kiri (hanya tampil di layar laptop/desktop >= lg) */}
                    {showSidebarInfo && (
                        <div className="hidden lg:block lg:col-span-5">
                            {InfoPanel}
                        </div>
                    )}

                    <div className={showSidebarInfo ? 'lg:col-span-7' : ''}>
                        <div className="rounded-3xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
                            {settings.banner_url && (
                                <div className={showSidebarInfo ? 'lg:hidden w-full bg-[#0D381E]' : 'w-full bg-[#0D381E]'}>
                                    <img src={settings.banner_url} alt={form.title} className="w-full aspect-[16/9] object-cover" />
                                </div>
                            )}
                            <div className="h-1.5 bg-gradient-to-r from-[#0D381E] via-[#144D29] to-[#BEF264]" />

                            <div className="p-5 sm:p-8 space-y-5">
                                <div className="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
                                    <div>
                                        <h2 className="text-lg sm:text-xl font-extrabold text-[#0D381E]">
                                            {mode === 'continuation' ? `Lanjutan: ${stage?.name ?? 'Tahap Berikutnya'}` : 'Isi formulir'}
                                        </h2>
                                        <p className="text-xs text-slate-500 mt-0.5">
                                            Kolom bertanda <span className="text-rose-600 font-bold">*</span> wajib diisi.
                                        </p>
                                    </div>
                                    <span className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold ${
                                        availability.accepting
                                            ? 'bg-emerald-50 text-[#144D29] border border-emerald-200'
                                            : 'bg-rose-50 text-rose-700 border border-rose-200'
                                    }`}>
                                        <span className={`w-2 h-2 rounded-full ${availability.accepting ? 'bg-emerald-600' : 'bg-rose-600'}`} />
                                        <span>{availability.accepting ? 'Menerima jawaban' : 'Ditutup'}</span>
                                    </span>
                                </div>

                                {showSidebarInfo && (
                                    <div className="lg:hidden rounded-2xl bg-[#F6FAF7] border border-emerald-100 p-3.5">
                                        <p className="text-sm font-extrabold text-[#0D381E] leading-snug">{form.title}</p>
                                        <p className="text-[11px] text-slate-500 mt-0.5">{organizerName}</p>
                                    </div>
                                )}

                                {/* Konten Teks Editor, Gambar & Tombol Tautan Khusus Tahap Aktif */}
                                {(stage?.content_html || (stage?.resources_json ?? []).length > 0) && (
                                    <div className="rounded-2xl bg-[#F6FAF7] border border-emerald-200/80 p-4 sm:p-5 space-y-3">
                                        <p className="text-[11px] font-extrabold uppercase tracking-wider text-[#144D29]">
                                            Informasi &amp; Pengumuman — {stage.name}
                                        </p>
                                        {stage.content_html && (
                                            <div
                                                className="text-xs sm:text-sm text-slate-700 leading-relaxed prose prose-sm max-w-none [&_img]:rounded-xl [&_img]:max-w-full [&_img]:my-2 [&_a]:text-[#144D29] [&_a]:underline"
                                                dangerouslySetInnerHTML={{ __html: stage.content_html }}
                                            />
                                        )}
                                        {(stage.resources_json ?? []).length > 0 && (
                                            <div className="flex flex-wrap gap-2 pt-1">
                                                {stage.resources_json.map((res, rIdx) => (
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
                                    </div>
                                )}

                                {/* Segment Stepper Bar (Jika Form Memiliki Segmen/Section) */}
                                {isMultiSegment && availability.accepting && (
                                    <div className="space-y-2.5">
                                        <div className="flex items-center justify-between text-[11px] font-bold text-[#144D29]">
                                            <span>Segmen {safeSegmentIdx + 1} dari {segments.length}: {activeSegment.title}</span>
                                            <span>{Math.round(((safeSegmentIdx + 1) / segments.length) * 100)}%</span>
                                        </div>
                                        <div className="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div
                                                className="h-full bg-gradient-to-r from-[#144D29] to-[#65a30d] transition-all duration-300"
                                                style={{ width: `${((safeSegmentIdx + 1) / segments.length) * 100}%` }}
                                            />
                                        </div>
                                        <div className="flex flex-wrap gap-1.5">
                                            {segments.map((seg, sIdx) => (
                                                <button
                                                    key={sIdx}
                                                    type="button"
                                                    onClick={() => setCurrentSegment(sIdx)}
                                                    className={`px-2.5 py-1 rounded-lg text-[10px] font-bold transition ${
                                                        sIdx === safeSegmentIdx
                                                            ? 'bg-[#144D29] text-white'
                                                            : sIdx < safeSegmentIdx
                                                                ? 'bg-emerald-50 text-[#144D29] border border-emerald-200'
                                                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200'
                                                    }`}
                                                >
                                                    {sIdx + 1}. {seg.title}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {savedDraftInfo && (
                                    <div className="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 space-y-1.5">
                                        <p className="font-bold">Draft berhasil disimpan pada {savedDraftInfo.savedAt}!</p>
                                        <p>Simpan tautan ini untuk melanjutkan pengisian kapan saja:</p>
                                        <a href={savedDraftInfo.url} className="block font-mono text-[11px] text-[#144D29] underline break-all font-bold">
                                            {savedDraftInfo.url}
                                        </a>
                                    </div>
                                )}

                                {deviceReceipt && (
                                    <div className="rounded-2xl bg-emerald-50/90 border border-emerald-200 p-4 text-xs text-[#0D381E] leading-relaxed">
                                        Jawaban atas nama <strong className="uppercase">{deviceReceipt.name}</strong> ({deviceReceipt.code}) sudah terkirim dari perangkat ini pada <strong>{deviceReceipt.time}</strong>. Isi lagi hanya bila perlu mengirim jawaban lain.{' '}
                                        <a href={deviceReceipt.trackingUrl} className="font-extrabold text-[#144D29] underline hover:text-[#0D381E]">
                                            Lihat data &amp; lacak status Anda →
                                        </a>
                                    </div>
                                )}

                                {props.flash?.success && (
                                    <div className="rounded-2xl bg-[#0D381E] text-white p-4 text-xs sm:text-sm space-y-2">
                                        <p className="font-bold text-[#BEF264]">{props.flash.success}</p>
                                        {props.flash?.submission_code && (
                                            <p className="font-mono text-xs">Submission ID: <strong>{props.flash.submission_code}</strong></p>
                                        )}
                                        {props.flash?.tracking_url && (
                                            <a
                                                href={props.flash.tracking_url}
                                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#BEF264] text-[#0D381E] text-xs font-extrabold hover:bg-white transition"
                                            >
                                                Buka Halaman Tracking &amp; Data Anda →
                                            </a>
                                        )}
                                    </div>
                                )}

                                {props.flash?.error && (
                                    <div className="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs sm:text-sm text-rose-700 font-semibold">
                                        {props.flash.error}
                                    </div>
                                )}

                                {!availability.accepting ? (
                                    <div className="rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center space-y-2">
                                        <p className="text-base font-bold text-slate-800">Formulir Tidak Menerima Jawaban</p>
                                        <p className="text-xs text-slate-500">{availability.reason}</p>
                                        {trackLookupUrl && (
                                            <div className="pt-2">
                                                <a
                                                    href={trackLookupUrl}
                                                    className="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-xs font-bold transition"
                                                >
                                                    Sudah Mendaftar? Lacak &amp; Akses Tahap Lanjutan →
                                                </a>
                                            </div>
                                        )}
                                    </div>
                                ) : (mode === 'continuation' && fields.length === 0) ? (
                                    <div className="space-y-4">
                                        <div className="rounded-2xl bg-[#F4F6F3] p-4 text-xs text-slate-700">
                                            <p className="font-bold text-[#144D29]">Identitas Terhubung Otomatis ({submission.submission_code})</p>
                                            <p className="mt-0.5">{submission.submitter_name} · {submission.submitter_email}</p>
                                        </div>
                                        <div className="rounded-2xl border border-emerald-200/80 bg-white p-5 text-center space-y-3">
                                            <p className="text-sm font-bold text-[#0D381E]">
                                                Tahap ini tidak memerlukan pengisian formulir tambahan.
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                Silakan baca informasi atau pengumuman di atas, lalu pantau riwayat perjalanan pengajuan Anda pada halaman tracking.
                                            </p>
                                            {trackLookupUrl && (
                                                <a
                                                    href={trackLookupUrl}
                                                    className="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-xs font-bold transition"
                                                >
                                                    Lihat Riwayat &amp; Status Lengkap →
                                                </a>
                                            )}
                                        </div>
                                    </div>
                                ) : (
                                    <form onSubmit={handleSubmit} className="space-y-5">
                                        {/* Active Segment Header */}
                                        {isMultiSegment && (
                                            <div className="rounded-2xl bg-[#F6FAF7] border border-emerald-100 p-4 space-y-1.5">
                                                <h3 className="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#144D29]">
                                                    {activeSegment.title}
                                                </h3>
                                                {activeSegment.description && (
                                                    <p className="text-xs text-slate-600">{activeSegment.description}</p>
                                                )}
                                                {activeSegment.help_url && (
                                                    <a
                                                        href={activeSegment.help_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white text-[#144D29] border border-emerald-200 text-xs font-bold"
                                                    >
                                                        <span>{activeSegment.help_label || activeSegment.help_url}</span>
                                                        <span>↗</span>
                                                    </a>
                                                )}
                                            </div>
                                        )}

                                        {/* Identitas Utama tampil di Segmen 1 */}
                                        {safeSegmentIdx === 0 && (
                                            mode === 'continuation' ? (
                                                <div className="rounded-2xl bg-[#F4F6F3] p-4 text-xs text-slate-700">
                                                    <p className="font-bold text-[#144D29]">Identitas Terhubung Otomatis ({submission.submission_code})</p>
                                                    <p className="mt-0.5">{submission.submitter_name} · {submission.submitter_email}</p>
                                                </div>
                                            ) : (
                                                <div className="grid sm:grid-cols-2 gap-4">
                                                    <div>
                                                        <label className="block text-xs font-bold text-slate-800 mb-1">
                                                            Nama lengkap <span className="text-rose-600">*</span>
                                                        </label>
                                                        <input
                                                            type="text"
                                                            placeholder="Sesuai kartu identitas"
                                                            value={name}
                                                            onChange={(e) => setName(e.target.value)}
                                                            required
                                                            className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#144D29] focus:outline-none"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label className="block text-xs font-bold text-slate-800 mb-1">
                                                            Email aktif <span className="text-rose-600">*</span>
                                                        </label>
                                                        <input
                                                            type="email"
                                                            placeholder="Salinan jawaban dikirim ke email ini"
                                                            value={email}
                                                            onChange={(e) => setEmail(e.target.value)}
                                                            required
                                                            className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#144D29] focus:outline-none"
                                                        />
                                                    </div>
                                                </div>
                                            )
                                        )}

                                        {(activeSegment?.fields ?? []).map((f) => (
                                            <div key={f.key} className="space-y-1.5">
                                                {f.type !== 'agreement' && (
                                                    <label className="block text-xs font-bold text-slate-800">
                                                        {f.label} {f.required && <span className="text-rose-600">*</span>}
                                                    </label>
                                                )}
                                                {f.description && (
                                                    <p className="text-[11px] text-slate-500 leading-relaxed">{f.description}</p>
                                                )}
                                                {f.help_url && (
                                                    <a
                                                        href={f.help_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#144D29] border border-emerald-200 text-xs font-bold transition"
                                                    >
                                                        <span>{f.help_label || f.help_url}</span>
                                                        <span>↗</span>
                                                    </a>
                                                )}

                                                {f.type === 'long_text' ? (
                                                    <textarea
                                                        rows={3}
                                                        required={f.required}
                                                        placeholder={f.placeholder || ''}
                                                        value={answers[f.key] ?? ''}
                                                        onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#144D29] focus:outline-none"
                                                    />
                                                ) : f.type === 'radio' ? (
                                                    <div className="space-y-2 pt-0.5">
                                                        {(f.options ?? []).map((opt) => (
                                                            <label key={opt} className="flex items-center gap-2.5 text-xs sm:text-sm text-slate-700 cursor-pointer p-2.5 rounded-xl border border-slate-200/80 hover:border-[#144D29]/40 bg-slate-50/50">
                                                                <input
                                                                    type="radio"
                                                                    name={`radio_${f.key}`}
                                                                    required={f.required}
                                                                    checked={answers[f.key] === opt}
                                                                    onChange={() => setAnswers({ ...answers, [f.key]: opt })}
                                                                    className="accent-[#144D29]"
                                                                />
                                                                <span>{opt}</span>
                                                            </label>
                                                        ))}
                                                    </div>
                                                ) : f.type === 'dropdown' ? (
                                                    <select
                                                        required={f.required}
                                                        value={answers[f.key] ?? ''}
                                                        onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-white focus:border-[#144D29] focus:outline-none"
                                                    >
                                                        <option value="">-- Pilih --</option>
                                                        {(f.options ?? []).map((opt) => (
                                                            <option key={opt} value={opt}>{opt}</option>
                                                        ))}
                                                    </select>
                                                ) : f.type === 'file' ? (
                                                    <input
                                                        type="file"
                                                        required={f.required && !answers[f.key]}
                                                        accept={f.accept || '.pdf,.doc,.docx,.jpg,.jpeg,.png'}
                                                        onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.files?.[0] ?? null })}
                                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#144D29] file:text-white file:font-semibold"
                                                    />
                                                ) : f.type === 'agreement' ? (
                                                    <label className="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                                                        <input
                                                            type="checkbox"
                                                            required={f.required}
                                                            checked={Boolean(answers[f.key])}
                                                            onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.checked })}
                                                            className="mt-0.5 accent-[#144D29]"
                                                        />
                                                        <span>
                                                            {f.checkbox_text || f.label || 'Ya, saya menyetujui pernyataan ini.'}
                                                            {f.required && <span className="text-rose-600 ml-1">*</span>}
                                                        </span>
                                                    </label>
                                                ) : (
                                                    <input
                                                        type={
                                                            f.type === 'number' || f.type === 'rating' ? 'number'
                                                                : f.type === 'date' ? 'date'
                                                                    : f.type === 'email' ? 'email'
                                                                        : f.type === 'phone' ? 'tel'
                                                                            : 'text'
                                                        }
                                                        required={f.required}
                                                        placeholder={f.placeholder || ''}
                                                        value={answers[f.key] ?? ''}
                                                        onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#144D29] focus:outline-none"
                                                    />
                                                )}
                                            </div>
                                        ))}

                                        {/* BLOK UU PDP di Segmen Terakhir */}
                                        {mode === 'initial' && isLastSegment && (
                                            <div className="rounded-2xl bg-[#F6FAF7] border border-emerald-200/80 p-4 space-y-3">
                                                <label className="flex items-start gap-2.5 text-xs text-slate-800 cursor-pointer leading-relaxed">
                                                    <input
                                                        type="checkbox"
                                                        required
                                                        checked={pdpConsent}
                                                        onChange={(e) => setPdpConsent(e.target.checked)}
                                                        className="mt-0.5 accent-[#144D29]"
                                                    />
                                                    <span>
                                                        Saya menyetujui <strong>{organizerName}</strong> memproses data pribadi yang saya isi di formulir ini hanya untuk tujuan yang tertulis di pemberitahuan, sesuai <strong>UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi</strong>.
                                                        <span className="text-rose-600 ml-1">*</span>
                                                    </span>
                                                </label>

                                                <div>
                                                    <button
                                                        type="button"
                                                        onClick={() => setShowPdpNotice((v) => !v)}
                                                        className="text-xs font-bold text-[#144D29] hover:underline"
                                                    >
                                                        {showPdpNotice ? 'Tutup pemberitahuan data pribadi ▲' : 'Baca pemberitahuan data pribadi ▼'}
                                                    </button>

                                                    {showPdpNotice && (
                                                        <div className="mt-3 pt-3 border-t border-emerald-200/70 space-y-2.5 text-[11px] text-slate-600 leading-relaxed">
                                                            <div>
                                                                <strong className="text-slate-800 block">Pengendali data</strong>
                                                                {organizerName} (Yota Adiwidya Center / SIYOTA).
                                                            </div>
                                                            <div>
                                                                <strong className="text-slate-800 block">Data yang dikumpulkan</strong>
                                                                {collectedLabels.join(', ')}.
                                                            </div>
                                                            <div>
                                                                <strong className="text-slate-800 block">Tujuan</strong>
                                                                Pendataan, seleksi, administrasi, dan pelaksanaan program sesuai keperluan yang dijelaskan di formulir ini. Tidak dipakai untuk keperluan lain dan tidak dibagikan kepada pihak lain di luar penyelenggara.
                                                            </div>
                                                            <div>
                                                                <strong className="text-slate-800 block">Email</strong>
                                                                Email Anda dipakai secara otomatis untuk mengirimkan salinan jawaban, tautan pelacakan status pengajuan, serta pemberitahuan tahap berikutnya.
                                                            </div>
                                                            <div>
                                                                <strong className="text-slate-800 block">Penyimpanan &amp; Hak Anda</strong>
                                                                Setelah mengirim, Anda mendapat tautan pribadi untuk melacak status, melihat data Anda, atau menghapus data kapan saja. Menghapus berarti menarik persetujuan ini.
                                                            </div>
                                                            <p>
                                                                <a href="https://siyota.or.id/kebijakan-privasi" target="_blank" rel="noreferrer" className="font-bold text-[#144D29] underline">
                                                                    Kebijakan Privasi SIYOTA ↗
                                                                </a>
                                                            </p>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        )}

                                        {mode === 'initial' && isLastSegment && (missingRequiredCount > 0 || !pdpConsent) && (
                                            <p className="text-[11px] text-slate-500">
                                                {missingRequiredCount > 0
                                                    ? `Lengkapi ${missingRequiredCount} isian wajib yang belum terisi${!pdpConsent ? ', lalu centang persetujuan data pribadi.' : '.'}`
                                                    : 'Centang persetujuan data pribadi (UU PDP) di atas untuk mengirim jawaban.'}
                                            </p>
                                        )}

                                        {/* Navigation & Submit / Simpan Draft Actions */}
                                        <div className="flex flex-wrap items-center justify-between gap-2.5 pt-2">
                                            <div className="flex items-center gap-2">
                                                {isMultiSegment && safeSegmentIdx > 0 && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setCurrentSegment((s) => Math.max(0, s - 1));
                                                            window.scrollTo({ top: 0, behavior: 'smooth' });
                                                        }}
                                                        className="px-4 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold transition"
                                                    >
                                                        ← Sebelumnya
                                                    </button>
                                                )}
                                                {mode === 'initial' && (
                                                    <button
                                                        type="button"
                                                        disabled={savingDraft}
                                                        onClick={handleExplicitSaveDraft}
                                                        className="px-4 py-3 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-[#144D29] text-xs sm:text-sm font-bold transition"
                                                    >
                                                        {savingDraft ? 'Menyimpan...' : 'Simpan Draft'}
                                                    </button>
                                                )}
                                            </div>

                                            <button
                                                type="submit"
                                                disabled={submitting || (isLastSegment && mode === 'initial' && !pdpConsent)}
                                                className="flex-1 sm:flex-none px-6 py-3 rounded-xl bg-[#144D29] disabled:bg-slate-300 text-white text-xs sm:text-sm font-bold hover:bg-[#0D381E] transition shadow-xs"
                                            >
                                                {isMultiSegment && !isLastSegment
                                                    ? 'Lanjut Segmen Berikutnya →'
                                                    : submitting
                                                        ? 'Mengirim jawaban...'
                                                        : 'Kirim jawaban →'}
                                            </button>
                                        </div>
                                    </form>
                                )}
                            </div>
                        </div>

                        {/* Info Ringkas Khusus HP (hanya deskripsi, penyelenggara & tahap — TANPA duplikat logo/banner/judul) */}
                        {showSidebarInfo && (
                            <div className="lg:hidden mt-6 space-y-3">
                                {form.description && (
                                    <div className="rounded-2xl bg-white/90 border border-slate-200/80 p-4 space-y-1.5">
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-slate-400">Informasi Formulir</p>
                                        <p className="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{form.description}</p>
                                    </div>
                                )}
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div className="flex items-start gap-3 p-3.5 rounded-2xl bg-white/90 border border-slate-200/80">
                                        <span className="w-8 h-8 rounded-xl bg-emerald-50 text-[#144D29] flex items-center justify-center shrink-0 text-[11px] font-extrabold">
                                            YT
                                        </span>
                                        <div className="text-xs">
                                            <p className="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Penyelenggara</p>
                                            <p className="font-bold text-slate-800 mt-0.5">{organizerName}</p>
                                            {form.project_scope && <p className="text-slate-500">{form.project_scope}</p>}
                                        </div>
                                    </div>
                                    {stage && (
                                        <div className="flex items-start gap-3 p-3.5 rounded-2xl bg-white/90 border border-slate-200/80">
                                            <span className="w-8 h-8 rounded-xl bg-lime-100 text-[#0D381E] flex items-center justify-center shrink-0 text-[11px] font-extrabold">
                                                0{stage.stage_number ?? 1}
                                            </span>
                                            <div className="text-xs">
                                                <p className="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Tahap Aktif</p>
                                                <p className="font-bold text-[#144D29] mt-0.5">{stage.name}</p>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                </div>

                <footer className="mt-8 text-center text-[11px] text-slate-500 space-y-1.5">
                    <p>Data Anda dilindungi sesuai <strong>UU Pelindungan Data Pribadi (UU No. 27 Tahun 2022)</strong>.</p>
                    <p className="flex flex-wrap items-center justify-center gap-3">
                        <span>&copy; {new Date().getFullYear()} {organizerName}</span>
                        <span>·</span>
                        <a href="https://siyota.or.id/kebijakan-privasi" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">Kebijakan Privasi</a>
                        <span>·</span>
                        <a href="https://siyota.or.id/syarat-ketentuan" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">Ketentuan Penggunaan</a>
                        <span>·</span>
                        <a href="https://siyota.or.id" target="_blank" rel="noreferrer" className="hover:text-[#144D29] underline">siyota.or.id</a>
                    </p>
                </footer>
            </div>
        </div>
    );
}
