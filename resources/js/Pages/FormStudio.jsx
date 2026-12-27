import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import FormLayout from '../Layouts/FormLayout';
import { CheckCircle2, Download, ExternalLink, Link2, Plus, Trash2 } from 'lucide-react';

const fieldTypes = [
    { value: 'short_text', label: 'Short Text' },
    { value: 'long_text', label: 'Long Text' },
    { value: 'number', label: 'Number' },
    { value: 'dropdown', label: 'Dropdown' },
    { value: 'radio', label: 'Radio' },
    { value: 'checkbox', label: 'Checkbox' },
    { value: 'date', label: 'Date' },
    { value: 'email', label: 'Email' },
    { value: 'phone', label: 'Phone' },
    { value: 'rating', label: 'Rating (1-5)' },
    { value: 'gps', label: 'GPS / Lokasi' },
    { value: 'agreement', label: 'Persetujuan / Consent' },
];

export default function FormStudio({ form, publicUrl }) {
    const [tab, setTab] = useState('builder');
    const [fields, setFields] = useState(form.latest_version?.fields_json ?? []);
    const [newField, setNewField] = useState({ label: '', type: 'short_text', required: true, optionsText: '', showIfField: '', showIfEquals: '' });

    const stageForm = useForm({ name: '', description: '', extra_question: '' });

    const addField = () => {
        if (!newField.label.trim()) return;
        const key = newField.label.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') + '_' + (fields.length + 1);
        const item = {
            key,
            type: newField.type,
            label: newField.label.trim(),
            required: newField.required,
            ...(newField.optionsText.trim() ? { options: newField.optionsText.split(',').map((s) => s.trim()).filter(Boolean) } : {}),
            ...(newField.showIfField && newField.showIfEquals ? { show_if: { field: newField.showIfField, equals: newField.showIfEquals } } : {}),
        };
        setFields([...fields, item]);
        setNewField({ label: '', type: 'short_text', required: true, optionsText: '', showIfField: '', showIfEquals: '' });
    };

    const publishVersion = () => {
        router.post(`/studio/${form.id}/versions`, { fields }, { preserveScroll: true });
    };

    const review = (submissionId, decision) => {
        const notes = window.prompt(`Catatan reviewer untuk keputusan "${decision}" (opsional):`, '') ?? '';
        router.post(`/submissions/${submissionId}/review`, { decision, notes }, { preserveScroll: true });
    };

    return (
        <FormLayout>
            <Head title={`Studio — ${form.title}`} />
            <div className="space-y-6">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <Link href="/" className="text-xs font-bold text-[#144D29] hover:underline">← Kembali ke Daftar Formulir</Link>
                        <h1 className="text-2xl font-bold text-slate-900 mt-1">{form.title}</h1>
                        <p className="text-xs text-slate-500 font-mono">
                            {form.code} · Versi v{form.latest_version?.version_number ?? 1} · {form.short_url ? `Short Link: ${form.short_url}` : publicUrl}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button
                            onClick={() => router.post(`/studio/${form.id}/short-link`, {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50"
                        >
                            <Link2 className="w-3.5 h-3.5 text-[#144D29]" /> Buat Short Link (P)
                        </button>
                        <a href={`/studio/${form.id}/export`} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                            <Download className="w-3.5 h-3.5" /> Ekspor CSV
                        </a>
                        <a href={publicUrl} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold">
                            Buka Form Publik <ExternalLink className="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>

                {/* 3 Studio Tabs */}
                <div className="flex gap-2 border-b border-slate-200 pb-2">
                    {[
                        ['builder', `1. Form Builder & Logic (${fields.length} field)`],
                        ['workflow', `2. Multi-Step Workflow (${form.workflow?.stages?.length ?? 0} tahap)`],
                        ['submissions', `3. Submission Manager (${form.submissions?.length ?? 0})`],
                    ].map(([id, label]) => (
                        <button
                            key={id}
                            onClick={() => setTab(id)}
                            className={`px-4 py-2 rounded-xl text-xs font-bold transition ${
                                tab === id ? 'bg-[#144D29] text-white' : 'bg-white text-slate-600 border border-slate-200'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {/* TAB 1: BUILDER + CONDITIONAL LOGIC + VERSIONING */}
                {tab === 'builder' && (
                    <div className="grid lg:grid-cols-12 gap-5">
                        <div className="lg:col-span-7 space-y-3">
                            {fields.map((f, idx) => (
                                <div key={f.key} className="rounded-2xl bg-white border border-slate-200 p-4 flex items-start justify-between gap-3">
                                    <div>
                                        <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-emerald-50 text-[#144D29] mr-2">{f.type}</span>
                                        <span className="font-bold text-sm text-slate-900">{f.label}</span>
                                        {f.required && <span className="text-rose-600 ml-1">*</span>}
                                        {f.options?.length > 0 && <p className="text-xs text-slate-500 mt-1">Opsi: {f.options.join(', ')}</p>}
                                        {f.show_if && <p className="text-xs text-indigo-700 mt-1 font-medium">Conditional Logic: tampil jika <code>{f.show_if.field}</code> = "{f.show_if.equals}"</p>}
                                    </div>
                                    <button onClick={() => setFields(fields.filter((_, i) => i !== idx))} className="text-rose-500 p-1 hover:bg-rose-50 rounded">
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            ))}
                            <button onClick={publishVersion} className="w-full py-3 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E]">
                                Publikasikan Versi Baru (v{(form.latest_version?.version_number ?? 1) + 1})
                            </button>
                        </div>

                        <div className="lg:col-span-5 rounded-2xl bg-white border border-slate-200 p-5 space-y-3 self-start">
                            <h3 className="font-bold text-sm text-slate-900">Tambah Komponen Field &amp; Logic</h3>
                            <input
                                value={newField.label}
                                onChange={(e) => setNewField({ ...newField, label: e.target.value })}
                                placeholder="Label pertanyaan..."
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                            <select
                                value={newField.type}
                                onChange={(e) => setNewField({ ...newField, type: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                            >
                                {fieldTypes.map((t) => <option key={t.value} value={t.value}>{t.label}</option>)}
                            </select>
                            {['dropdown', 'radio', 'checkbox'].includes(newField.type) && (
                                <input
                                    value={newField.optionsText}
                                    onChange={(e) => setNewField({ ...newField, optionsText: e.target.value })}
                                    placeholder="Opsi dipisah koma (misal: Volunteer, Internship, Partner)"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                                />
                            )}
                            <div className="p-3 rounded-xl bg-[#F4F6F3] space-y-2">
                                <p className="text-[11px] font-bold text-slate-600">Conditional Logic (Opsional)</p>
                                <input
                                    value={newField.showIfField}
                                    onChange={(e) => setNewField({ ...newField, showIfField: e.target.value })}
                                    placeholder="Key field pemicu (misal: jalur_pendaftaran)"
                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs"
                                />
                                <input
                                    value={newField.showIfEquals}
                                    onChange={(e) => setNewField({ ...newField, showIfEquals: e.target.value })}
                                    placeholder="Nilai pemicu (misal: Volunteer)"
                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs"
                                />
                            </div>
                            <button type="button" onClick={addField} className="w-full py-2.5 rounded-xl bg-[#E8F3EB] text-[#144D29] text-xs font-bold inline-flex items-center justify-center gap-1">
                                <Plus className="w-4 h-4" /> Tambah Field ke Draft
                            </button>
                        </div>
                    </div>
                )}

                {/* TAB 2: MULTI-STEP WORKFLOW */}
                {tab === 'workflow' && (
                    <div className="grid lg:grid-cols-12 gap-5">
                        <div className="lg:col-span-7 space-y-3">
                            {(form.workflow?.stages ?? []).map((st) => (
                                <div key={st.id} className="rounded-2xl bg-white border border-slate-200 p-4">
                                    <div className="flex items-center justify-between">
                                        <span className="text-xs font-extrabold text-[#144D29]">TAHAP 0{st.stage_number}</span>
                                        <span className="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{st.approval_mode}</span>
                                    </div>
                                    <h3 className="font-bold text-base text-slate-900 mt-1">{st.name}</h3>
                                    {st.description && <p className="text-xs text-slate-500 mt-0.5">{st.description}</p>}
                                    {st.fields_json?.length > 0 && (
                                        <p className="text-xs text-emerald-700 mt-2 font-semibold">
                                            +{st.fields_json.length} pertanyaan lanjutan tahap ini (peserta tidak perlu isi ulang identitas).
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                stageForm.post(`/studio/${form.id}/stages`, { onSuccess: () => stageForm.reset() });
                            }}
                            className="lg:col-span-5 rounded-2xl bg-white border border-slate-200 p-5 space-y-3 self-start"
                        >
                            <h3 className="font-bold text-sm text-slate-900">Tambah Tahap Workflow Baru</h3>
                            <input
                                value={stageForm.data.name}
                                onChange={(e) => stageForm.setData('name', e.target.value)}
                                placeholder="Nama tahap (misal: STEP 06 — Evaluasi Akhir)"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                required
                            />
                            <textarea
                                rows={2}
                                value={stageForm.data.description}
                                onChange={(e) => stageForm.setData('description', e.target.value)}
                                placeholder="Deskripsi singkat tahap ini..."
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />
                            <input
                                value={stageForm.data.extra_question}
                                onChange={(e) => stageForm.setData('extra_question', e.target.value)}
                                placeholder="Pertanyaan lanjutan tahap ini (opsional)"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />
                            <button type="submit" disabled={stageForm.processing} className="w-full py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-bold">
                                + Tambah Tahap Workflow
                            </button>
                        </form>
                    </div>
                )}

                {/* TAB 3: SUBMISSION MANAGER + REVIEW & APPROVAL */}
                {tab === 'submissions' && (
                    <div className="space-y-3">
                        {(form.submissions ?? []).length === 0 ? (
                            <div className="rounded-2xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                                Belum ada peserta yang mengisi formulir ini. Bagikan link publik di atas!
                            </div>
                        ) : (
                            form.submissions.map((sub) => (
                                <div key={sub.id} className="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                                    <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-mono text-xs font-extrabold px-2.5 py-1 rounded-lg bg-[#E8F3EB] text-[#144D29]">
                                                    {sub.submission_code}
                                                </span>
                                                <span className="font-bold text-slate-900">{sub.submitter_name}</span>
                                                <span className="text-xs text-slate-500">({sub.submitter_email})</span>
                                            </div>
                                            <p className="text-xs text-slate-600 mt-1">
                                                Tahap Aktif: <strong>{sub.current_stage?.name ?? 'Selesai'}</strong> · Status: <strong className="uppercase">{sub.status}</strong>
                                            </p>
                                            {sub.status === 'stage_unlocked' && (
                                                <p className="text-xs text-indigo-700 mt-1 font-mono">
                                                    Link Lanjutan Peserta: <a href={`/s/${sub.submission_code}/${sub.access_token}`} target="_blank" rel="noreferrer" className="underline">/s/{sub.submission_code}/{sub.access_token}</a>
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-2 shrink-0">
                                            <button onClick={() => review(sub.id, 'approved')} className="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-bold inline-flex items-center gap-1">
                                                <CheckCircle2 className="w-3.5 h-3.5" /> Lolos Tahap Ini
                                            </button>
                                            <button onClick={() => review(sub.id, 'rejected')} className="px-3.5 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                                                Tolak
                                            </button>
                                        </div>
                                    </div>
                                    <div className="rounded-xl bg-[#F4F6F3] p-3 text-xs space-y-1">
                                        {(sub.responses ?? []).map((r) => (
                                            <div key={r.id}>
                                                <span className="font-bold text-[#144D29]">{r.stage?.name ?? 'Tahap'}:</span>{' '}
                                                <span className="text-slate-700">{JSON.stringify(r.answers_json)}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>
        </FormLayout>
    );
}
