import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import FormLayout from '../Layouts/FormLayout';
import { CheckCircle2, Download, ExternalLink, Link2, Pencil, Plus, Settings2, Trash2 } from 'lucide-react';

const fieldTypes = [
    { value: 'short_text', label: 'Short Text (Teks Singkat)' },
    { value: 'long_text', label: 'Long Text (Paragraf)' },
    { value: 'dropdown', label: 'Dropdown (Pilihan)' },
    { value: 'radio', label: 'Radio (Pilihan Tunggal)' },
    { value: 'file', label: 'File Upload (PDF / Foto / Dokumen)' },
    { value: 'date', label: 'Date (Tanggal)' },
    { value: 'number', label: 'Number (Angka)' },
    { value: 'email', label: 'Email' },
    { value: 'phone', label: 'Phone / WhatsApp' },
    { value: 'agreement', label: 'Checkbox Pernyataan / Consent' },
    { value: 'section', label: 'Section Header (Judul Bagian)' },
];

const emptyDraft = {
    label: '',
    type: 'short_text',
    required: true,
    placeholder: '',
    description: '',
    help_label: '',
    help_url: '',
    optionsText: '',
    showIfField: '',
    showIfEquals: '',
};

export default function FormStudio({ form, publicUrl, analytics = {} }) {
    const settings = form.settings_json ?? {};
    const [tab, setTab] = useState('builder');
    const [fields, setFields] = useState(form.latest_version?.fields_json ?? []);
    const [draft, setDraft] = useState(emptyDraft);
    const [editingIndex, setEditingIndex] = useState(null);

    const stageForm = useForm({ name: '', description: '', extra_question: '' });
    const [editingStage, setEditingStage] = useState(null);
    const [stageEditor, setStageEditor] = useState({
        name: '',
        description: '',
        content_html: '',
        visibility: 'passed_only',
        allowed_emails_text: '',
        resources: [],
        fields: [],
    });
    const [newResLabel, setNewResLabel] = useState('');
    const [newResUrl, setNewResUrl] = useState('');
    const [newStageQ, setNewStageQ] = useState('');
    const [newStageQType, setNewStageQType] = useState('long_text');

    const openStageEditor = (st) => {
        setEditingStage(st);
        setStageEditor({
            name: st.name ?? '',
            description: st.description ?? '',
            content_html: st.content_html ?? '',
            visibility: st.visibility ?? 'passed_only',
            allowed_emails_text: (st.allowed_emails ?? []).join(', '),
            resources: st.resources_json ?? [],
            fields: st.fields_json ?? [],
        });
    };

    const insertHtmlTag = (tag) => {
        const snippet = tag === 'link'
            ? '<a href="https://siyota.or.id" target="_blank">Klik di sini</a>'
            : tag === 'ul'
                ? '<ul><li>Poin 1</li><li>Poin 2</li></ul>'
                : `<${tag}>Teks</${tag}>`;
        setStageEditor((prev) => ({
            ...prev,
            content_html: (prev.content_html ? prev.content_html + '\n' : '') + snippet,
        }));
    };

    const saveStageEditor = (e) => {
        e.preventDefault();
        if (!editingStage) return;
        router.patch(`/studio/${form.id}/stages/${editingStage.id}`, stageEditor, {
            preserveScroll: true,
            onSuccess: () => setEditingStage(null),
        });
    };

    const settingsForm = useForm({
        title: form.title ?? '',
        description: form.description ?? '',
        status: form.status ?? 'published',
        organization_scope: form.organization_scope ?? 'Yayasan Yota Wujudkan Asa',
        project_scope: form.project_scope ?? '',
        max_submissions: settings.max_submissions ?? '',
        closes_at: settings.closes_at ? String(settings.closes_at).slice(0, 16) : '',
        limit_one_per_email: Boolean(settings.limit_one_per_email ?? false),
        show_sidebar_info: settings.show_sidebar_info !== false,
        send_email_copy: settings.send_email_copy !== false,
        contact_info: settings.contact_info ?? '',
        banner_file: null,
        remove_banner: false,
    });

    const saveFieldToDraft = () => {
        if (!draft.label.trim()) return;
        const existingKey = editingIndex !== null ? fields[editingIndex]?.key : null;
        const key = existingKey || (
            draft.label.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') + '_' + (fields.length + 1)
        );

        const item = {
            key,
            type: draft.type,
            label: draft.label.trim(),
            required: draft.type === 'section' ? false : draft.required,
            ...(draft.placeholder.trim() ? { placeholder: draft.placeholder.trim() } : {}),
            ...(draft.description.trim() ? { description: draft.description.trim() } : {}),
            ...(draft.help_url.trim() ? { help_url: draft.help_url.trim(), help_label: draft.help_label.trim() || draft.help_url.trim() } : {}),
            ...(draft.optionsText.trim() ? { options: draft.optionsText.split(',').map((s) => s.trim()).filter(Boolean) } : {}),
            ...(draft.showIfField && draft.showIfEquals ? { show_if: { field: draft.showIfField, equals: draft.showIfEquals } } : {}),
        };

        if (editingIndex !== null) {
            const next = [...fields];
            next[editingIndex] = { ...fields[editingIndex], ...item };
            setFields(next);
            setEditingIndex(null);
        } else {
            setFields([...fields, item]);
        }
        setDraft(emptyDraft);
    };

    const startEditField = (idx) => {
        const f = fields[idx];
        setEditingIndex(idx);
        setDraft({
            label: f.label ?? '',
            type: f.type ?? 'short_text',
            required: f.required !== false,
            placeholder: f.placeholder ?? '',
            description: f.description ?? '',
            help_label: f.help_label ?? '',
            help_url: f.help_url ?? '',
            optionsText: (f.options ?? []).join(', '),
            showIfField: f.show_if?.field ?? '',
            showIfEquals: f.show_if?.equals ?? '',
        });
    };

    const publishVersion = () => {
        router.post(`/studio/${form.id}/versions`, { fields }, { preserveScroll: true });
    };

    const saveSettings = (e) => {
        e.preventDefault();
        router.post(`/studio/${form.id}/settings`, {
            _method: 'PATCH',
            ...settingsForm.data,
        }, {
            forceFormData: true,
            preserveScroll: true,
        });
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
                            {form.code} · Versi v{form.latest_version?.version_number ?? 1} · Status: {form.status} · {form.short_url ? `Short Link: ${form.short_url}` : publicUrl}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button
                            onClick={() => router.post(`/studio/${form.id}/short-link`, {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50"
                        >
                            <Link2 className="w-3.5 h-3.5 text-[#144D29]" /> Buat Short Link (P)
                        </button>
                        <a href={`/studio/${form.id}/export-excel`} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-[#144D29] hover:bg-emerald-100">
                            <Download className="w-3.5 h-3.5" /> Ekspor Excel (.xlsx)
                        </a>
                        <a href={`/studio/${form.id}/export`} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                            <Download className="w-3.5 h-3.5" /> CSV
                        </a>
                        <a href={publicUrl} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold">
                            Buka Form Publik <ExternalLink className="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>

                {/* 6 Studio Tabs */}
                <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
                    {[
                        ['builder', `1. Edit Field & Segmen (${fields.length})`],
                        ['settings', '2. Edit Form, Tampilan & Batasan'],
                        ['workflow', `3. Multi-Step Workflow (${form.workflow?.stages?.length ?? 0} tahap)`],
                        ['submissions', `4. Submission & PDF (${form.submissions?.length ?? 0})`],
                        ['drafts', `5. Draft Peserta (${form.drafts?.length ?? 0})`],
                        ['analytics', `6. Statistik & Klik (${analytics.total_views ?? 0})`],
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

                {/* TAB 1: BUILDER + INLINE EDIT + PLACEHOLDER/CONTOH + VERSIONING */}
                {tab === 'builder' && (
                    <div className="grid lg:grid-cols-12 gap-5">
                        <div className="lg:col-span-7 space-y-3">
                            {fields.map((f, idx) => (
                                <div key={`${f.key}-${idx}`} className={`rounded-2xl bg-white border p-4 flex items-start justify-between gap-3 ${editingIndex === idx ? 'border-[#144D29] ring-2 ring-[#144D29]/15' : 'border-slate-200'}`}>
                                    <div className="min-w-0">
                                        <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-emerald-50 text-[#144D29] mr-2">{f.type}</span>
                                        <span className="font-bold text-sm text-slate-900">{f.label}</span>
                                        {f.required && <span className="text-rose-600 ml-1">*</span>}
                                        {f.placeholder && <p className="text-xs text-slate-400 mt-1">Contoh isian: "{f.placeholder}"</p>}
                                        {f.description && <p className="text-xs text-slate-500 mt-0.5">{f.description}</p>}
                                        {f.help_url && <p className="text-xs text-emerald-700 mt-0.5">Tautan template: {f.help_url}</p>}
                                        {f.options?.length > 0 && <p className="text-xs text-slate-500 mt-1">Opsi: {f.options.join(', ')}</p>}
                                        {f.show_if && <p className="text-xs text-indigo-700 mt-1 font-medium">Conditional Logic: tampil jika <code>{f.show_if.field}</code> = "{f.show_if.equals}"</p>}
                                    </div>
                                    <div className="flex items-center gap-1 shrink-0">
                                        <button type="button" onClick={() => startEditField(idx)} title="Edit field" className="text-[#144D29] p-1.5 hover:bg-emerald-50 rounded-lg">
                                            <Pencil className="w-4 h-4" />
                                        </button>
                                        <button type="button" onClick={() => setFields(fields.filter((_, i) => i !== idx))} title="Hapus field" className="text-rose-500 p-1.5 hover:bg-rose-50 rounded-lg">
                                            <Trash2 className="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            ))}
                            <button onClick={publishVersion} className="w-full py-3 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E]">
                                Simpan &amp; Publikasikan Versi Baru (v{(form.latest_version?.version_number ?? 1) + 1})
                            </button>
                        </div>

                        <div className="lg:col-span-5 rounded-2xl bg-white border border-slate-200 p-5 space-y-3 self-start sticky top-6">
                            <div className="flex items-center justify-between">
                                <h3 className="font-bold text-sm text-slate-900">
                                    {editingIndex !== null ? `Edit Field #${editingIndex + 1}` : 'Tambah Komponen Field'}
                                </h3>
                                {editingIndex !== null && (
                                    <button type="button" onClick={() => { setEditingIndex(null); setDraft(emptyDraft); }} className="text-xs text-slate-500 hover:underline">
                                        Batal Edit
                                    </button>
                                )}
                            </div>
                            <input
                                value={draft.label}
                                onChange={(e) => setDraft({ ...draft, label: e.target.value })}
                                placeholder="Label pertanyaan..."
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                            <select
                                value={draft.type}
                                onChange={(e) => setDraft({ ...draft, type: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                            >
                                {fieldTypes.map((t) => <option key={t.value} value={t.value}>{t.label}</option>)}
                            </select>

                            {draft.type !== 'section' && (
                                <label className="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={draft.required}
                                        onChange={(e) => setDraft({ ...draft, required: e.target.checked })}
                                        className="accent-[#144D29]"
                                    />
                                    <span>Wajib diisi (*)</span>
                                </label>
                            )}

                            <input
                                value={draft.placeholder}
                                onChange={(e) => setDraft({ ...draft, placeholder: e.target.value })}
                                placeholder="Contoh isian / Placeholder (opsional, misal: 08123456789)"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />

                            <textarea
                                rows={2}
                                value={draft.description}
                                onChange={(e) => setDraft({ ...draft, description: e.target.value })}
                                placeholder="Keterangan / panduan singkat di bawah label (opsional)"
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />

                            <div className="grid grid-cols-2 gap-2">
                                <input
                                    value={draft.help_label}
                                    onChange={(e) => setDraft({ ...draft, help_label: e.target.value })}
                                    placeholder="Teks tombol link (opsional)"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                                />
                                <input
                                    value={draft.help_url}
                                    onChange={(e) => setDraft({ ...draft, help_url: e.target.value })}
                                    placeholder="URL template https://..."
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                                />
                            </div>

                            {['dropdown', 'radio', 'checkbox'].includes(draft.type) && (
                                <input
                                    value={draft.optionsText}
                                    onChange={(e) => setDraft({ ...draft, optionsText: e.target.value })}
                                    placeholder="Opsi dipisah koma (misal: Setiap hari, Akhir pekan saja)"
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                                />
                            )}

                            <div className="p-3 rounded-xl bg-[#F4F6F3] space-y-2">
                                <p className="text-[11px] font-bold text-slate-600">Conditional Logic (Opsional)</p>
                                <input
                                    value={draft.showIfField}
                                    onChange={(e) => setDraft({ ...draft, showIfField: e.target.value })}
                                    placeholder="Key field pemicu (misal: jalur_pendaftaran)"
                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs"
                                />
                                <input
                                    value={draft.showIfEquals}
                                    onChange={(e) => setDraft({ ...draft, showIfEquals: e.target.value })}
                                    placeholder="Nilai pemicu (misal: Volunteer)"
                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs"
                                />
                            </div>

                            <button type="button" onClick={saveFieldToDraft} className="w-full py-2.5 rounded-xl bg-[#E8F3EB] hover:bg-[#d8ecde] text-[#144D29] text-xs font-bold inline-flex items-center justify-center gap-1">
                                <Plus className="w-4 h-4" /> {editingIndex !== null ? 'Terapkan Perubahan Field' : 'Tambah Field ke Draft'}
                            </button>
                        </div>
                    </div>
                )}

                {/* TAB 2: EDIT FORM METADATA, TAMPILAN 2 SISI OPSIONAL & BATASAN PENGISIAN */}
                {tab === 'settings' && (
                    <form onSubmit={saveSettings} className="max-w-3xl rounded-2xl bg-white border border-slate-200 p-6 space-y-5">
                        <div className="flex items-center gap-2 pb-3 border-b border-slate-100">
                            <Settings2 className="w-4 h-4 text-[#144D29]" />
                            <h2 className="font-bold text-base text-slate-900">Pengaturan Form, Tampilan &amp; Batasan Pengisian</h2>
                        </div>

                        <div className="grid sm:grid-cols-2 gap-4">
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 mb-1">Judul Formulir *</label>
                                <input
                                    value={settingsForm.data.title}
                                    onChange={(e) => settingsForm.setData('title', e.target.value)}
                                    required
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold"
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 mb-1">Deskripsi &amp; Informasi Formulir</label>
                                <textarea
                                    rows={3}
                                    value={settingsForm.data.description}
                                    onChange={(e) => settingsForm.setData('description', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Status Formulir</label>
                                <select
                                    value={settingsForm.data.status}
                                    onChange={(e) => settingsForm.setData('status', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-white"
                                >
                                    <option value="published">Published (Menerima Jawaban)</option>
                                    <option value="closed">Closed (Ditutup)</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Nama Penyelenggara</label>
                                <input
                                    value={settingsForm.data.organization_scope}
                                    onChange={(e) => settingsForm.setData('organization_scope', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Batas Maksimal Pengisian (Kuota)</label>
                                <input
                                    type="number"
                                    min="1"
                                    placeholder="Kosongkan jika tanpa batas"
                                    value={settingsForm.data.max_submissions}
                                    onChange={(e) => settingsForm.setData('max_submissions', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Batas Waktu Pengisian (Opsional)</label>
                                <input
                                    type="datetime-local"
                                    value={settingsForm.data.closes_at}
                                    onChange={(e) => settingsForm.setData('closes_at', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 mb-1">Kontak / Informasi Panitia (Opsional)</label>
                                <input
                                    placeholder="Contoh: WhatsApp 085322068702"
                                    value={settingsForm.data.contact_info}
                                    onChange={(e) => settingsForm.setData('contact_info', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div className="sm:col-span-2 space-y-2 pt-2 border-t border-slate-100">
                                <label className="block text-xs font-bold text-slate-700">Banner Header Formulir (Opsional · Rasio 16:9)</label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    onChange={(e) => settingsForm.setData('banner_file', e.target.files?.[0] ?? null)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#144D29] file:text-white file:font-semibold"
                                />
                                {settings.banner_url && (
                                    <div className="flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
                                        <img src={settings.banner_url} alt="Banner Formulir" className="w-48 aspect-[16/9] object-cover rounded-xl border border-slate-200" />
                                        <label className="flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                                            <input
                                                type="checkbox"
                                                checked={settingsForm.data.remove_banner}
                                                onChange={(e) => settingsForm.setData('remove_banner', e.target.checked)}
                                                className="accent-rose-600"
                                            />
                                            <span>Hapus banner saat simpan</span>
                                        </label>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="space-y-2.5 pt-2 border-t border-slate-100 text-xs">
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={settingsForm.data.show_sidebar_info}
                                    onChange={(e) => settingsForm.setData('show_sidebar_info', e.target.checked)}
                                    className="accent-[#144D29]"
                                />
                                <span><strong>Tampilkan Panel Informasi &amp; Deskripsi 2 Sisi</strong> (Laptop: kiri info, kanan form · HP: form di atas, info di bawah)</span>
                            </label>
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={settingsForm.data.limit_one_per_email}
                                    onChange={(e) => settingsForm.setData('limit_one_per_email', e.target.checked)}
                                    className="accent-[#144D29]"
                                />
                                <span><strong>Batasi 1x Pengisian per Email</strong> (mencegah pengiriman ganda dari email yang sama)</span>
                            </label>
                            <label className="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={settingsForm.data.send_email_copy}
                                    onChange={(e) => settingsForm.setData('send_email_copy', e.target.checked)}
                                    className="accent-[#144D29]"
                                />
                                <span><strong>Kirim Otomatis Salinan Jawaban &amp; Link Tracking Paket ke Email Pengisi</strong></span>
                            </label>
                        </div>

                        <button type="submit" disabled={settingsForm.processing} className="px-6 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E]">
                            {settingsForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Formulir'}
                        </button>
                    </form>
                )}

                {/* TAB 3: MULTI-STEP WORKFLOW (RICH CONTENT + FORM + PUBLIC/PRIVATE VISIBILITY) */}
                {tab === 'workflow' && (
                    <div className="grid lg:grid-cols-12 gap-5">
                        <div className="lg:col-span-6 space-y-3">
                            {(form.workflow?.stages ?? []).map((st) => {
                                const visBadge = {
                                    public: { label: '🌐 Umum (Semua Peserta)', cls: 'bg-sky-50 text-sky-800 border-sky-200' },
                                    passed_only: { label: '🔓 Privat: Khusus Lolos', cls: 'bg-emerald-50 text-[#144D29] border-emerald-200' },
                                    rejected_only: { label: '🚫 Privat: Khusus Tidak Lolos', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
                                    specific_emails: { label: `👤 Privat: ${(st.allowed_emails ?? []).length} Email Tertentu`, cls: 'bg-amber-50 text-amber-800 border-amber-200' },
                                }[st.visibility ?? 'passed_only'] ?? { label: 'Privat', cls: 'bg-slate-100 text-slate-600 border-slate-200' };

                                return (
                                    <div key={st.id} className={`rounded-2xl bg-white border p-4 space-y-2 ${editingStage?.id === st.id ? 'border-[#144D29] ring-2 ring-[#144D29]/15' : 'border-slate-200'}`}>
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-xs font-extrabold text-[#144D29]">TAHAP 0{st.stage_number}</span>
                                            <div className="flex items-center gap-2">
                                                <span className={`text-[10px] px-2.5 py-0.5 rounded-full border font-bold ${visBadge.cls}`}>
                                                    {visBadge.label}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => openStageEditor(st)}
                                                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#E8F3EB] hover:bg-[#d5ebd9] text-[#144D29] text-[11px] font-bold"
                                                >
                                                    <Pencil className="w-3 h-3" /> Edit Konten &amp; Akses
                                                </button>
                                            </div>
                                        </div>
                                        <h3 className="font-bold text-base text-slate-900">{st.name}</h3>
                                        {st.description && <p className="text-xs text-slate-500">{st.description}</p>}
                                        <div className="flex flex-wrap gap-2 pt-1 text-[11px] font-semibold">
                                            {st.content_html && <span className="px-2 py-0.5 rounded bg-slate-100 text-slate-700">📝 Ada Konten Teks/Info</span>}
                                            {(st.resources_json ?? []).length > 0 && <span className="px-2 py-0.5 rounded bg-slate-100 text-slate-700">🔗 {st.resources_json.length} Link/Materi</span>}
                                            {(st.fields_json ?? []).length > 0 && <span className="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800">📋 +{st.fields_json.length} Field Form Lanjutan</span>}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        <div className="lg:col-span-6 space-y-5 self-start sticky top-6">
                            {editingStage ? (
                                <form onSubmit={saveStageEditor} className="rounded-2xl bg-white border-2 border-[#144D29]/40 p-5 space-y-4 shadow-xs">
                                    <div className="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <h3 className="font-bold text-sm text-[#0D381E]">
                                            Edit Tahap 0{editingStage.stage_number} — Konten, Form &amp; Akses
                                        </h3>
                                        <button type="button" onClick={() => setEditingStage(null)} className="text-xs text-slate-500 hover:underline">
                                            Tutup
                                        </button>
                                    </div>

                                    <div className="space-y-2.5">
                                        <input
                                            value={stageEditor.name}
                                            onChange={(e) => setStageEditor({ ...stageEditor, name: e.target.value })}
                                            placeholder="Nama tahap..."
                                            required
                                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold"
                                        />
                                        <input
                                            value={stageEditor.description}
                                            onChange={(e) => setStageEditor({ ...stageEditor, description: e.target.value })}
                                            placeholder="Ringkasan singkat tahap..."
                                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                                        />
                                    </div>

                                    {/* Visibilitas & Target Penerima */}
                                    <div className="p-3.5 rounded-xl bg-[#F6FAF7] border border-emerald-100 space-y-2">
                                        <label className="block text-xs font-bold text-[#0D381E]">Siapa yang Boleh Melihat Konten/Form Tahap Ini?</label>
                                        <select
                                            value={stageEditor.visibility}
                                            onChange={(e) => setStageEditor({ ...stageEditor, visibility: e.target.value })}
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold"
                                        >
                                            <option value="public">🌐 Umum — Semua peserta bisa melihat</option>
                                            <option value="passed_only">🔓 Privat — Hanya peserta yang LOLOS ke tahap ini</option>
                                            <option value="rejected_only">🚫 Privat — Hanya peserta yang TIDAK LOLOS (pesan evaluasi)</option>
                                            <option value="specific_emails">👤 Privat — Hanya email/akun tertentu saja</option>
                                        </select>
                                        {stageEditor.visibility === 'specific_emails' && (
                                            <textarea
                                                rows={2}
                                                value={stageEditor.allowed_emails_text}
                                                onChange={(e) => setStageEditor({ ...stageEditor, allowed_emails_text: e.target.value })}
                                                placeholder="Masukkan daftar email dipisah koma atau baris baru (misal: budi@gmail.com, ani@gmail.com)"
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono"
                                            />
                                        )}
                                    </div>

                                    {/* Rich Text Content Editor */}
                                    <div className="space-y-1.5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <label className="text-xs font-bold text-slate-800">Konten Informasi / Pengumuman (HTML / Teks Editor)</label>
                                            <div className="flex gap-1">
                                                {[
                                                    ['strong', 'B'],
                                                    ['em', 'I'],
                                                    ['h4', 'Judul'],
                                                    ['ul', 'List'],
                                                    ['link', 'Link'],
                                                ].map(([t, lbl]) => (
                                                    <button
                                                        key={t}
                                                        type="button"
                                                        onClick={() => insertHtmlTag(t)}
                                                        className="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-700"
                                                    >
                                                        {lbl}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                        <textarea
                                            rows={4}
                                            value={stageEditor.content_html}
                                            onChange={(e) => setStageEditor({ ...stageEditor, content_html: e.target.value })}
                                            placeholder="Tulis panduan, jadwal wawancara, informasi lolos/tidak lolos, link grup WA, atau instruksi pembekalan..."
                                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono"
                                        />
                                    </div>

                                    {/* Tautan / Lampiran Tombol (Zoom, Guidebook, Grup WA, Short Course) */}
                                    <div className="space-y-2 pt-2 border-t border-slate-100">
                                        <label className="block text-xs font-bold text-slate-800">Tombol Tautan / Materi Tambahan (Opsional)</label>
                                        {stageEditor.resources.map((r, idx) => (
                                            <div key={idx} className="flex items-center justify-between gap-2 text-xs bg-slate-50 px-3 py-1.5 rounded-lg">
                                                <span className="truncate"><strong>{r.label}</strong> — {r.url}</span>
                                                <button type="button" onClick={() => setStageEditor({ ...stageEditor, resources: stageEditor.resources.filter((_, i) => i !== idx) })} className="text-rose-600 font-bold">×</button>
                                            </div>
                                        ))}
                                        <div className="grid grid-cols-12 gap-1.5">
                                            <input
                                                value={newResLabel}
                                                onChange={(e) => setNewResLabel(e.target.value)}
                                                placeholder="Judul tombol (misal: Gabung Grup WA)"
                                                className="col-span-5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs"
                                            />
                                            <input
                                                value={newResUrl}
                                                onChange={(e) => setNewResUrl(e.target.value)}
                                                placeholder="https://..."
                                                className="col-span-5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    if (!newResLabel.trim() || !newResUrl.trim()) return;
                                                    setStageEditor({ ...stageEditor, resources: [...stageEditor.resources, { label: newResLabel.trim(), url: newResUrl.trim() }] });
                                                    setNewResLabel('');
                                                    setNewResUrl('');
                                                }}
                                                className="col-span-2 rounded-lg bg-[#E8F3EB] text-[#144D29] text-xs font-bold"
                                            >
                                                + Link
                                            </button>
                                        </div>
                                    </div>

                                    {/* Field Form Lanjutan Khusus Tahap Ini */}
                                    <div className="space-y-2 pt-2 border-t border-slate-100">
                                        <label className="block text-xs font-bold text-slate-800">Pertanyaan Formulir Khusus Tahap Ini (Opsional)</label>
                                        {stageEditor.fields.map((sf, idx) => (
                                            <div key={idx} className="flex items-center justify-between gap-2 text-xs bg-emerald-50/70 px-3 py-1.5 rounded-lg">
                                                <span className="truncate"><strong className="uppercase text-[10px] mr-1">[{sf.type}]</strong> {sf.label}</span>
                                                <button type="button" onClick={() => setStageEditor({ ...stageEditor, fields: stageEditor.fields.filter((_, i) => i !== idx) })} className="text-rose-600 font-bold">×</button>
                                            </div>
                                        ))}
                                        <div className="grid grid-cols-12 gap-1.5">
                                            <input
                                                value={newStageQ}
                                                onChange={(e) => setNewStageQ(e.target.value)}
                                                placeholder="Label pertanyaan / upload berkas tahap ini..."
                                                className="col-span-6 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs"
                                            />
                                            <select
                                                value={newStageQType}
                                                onChange={(e) => setNewStageQType(e.target.value)}
                                                className="col-span-4 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs"
                                            >
                                                <option value="short_text">Teks Singkat</option>
                                                <option value="long_text">Paragraf</option>
                                                <option value="file">Upload File</option>
                                                <option value="date">Tanggal</option>
                                                <option value="agreement">Checkbox</option>
                                            </select>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    if (!newStageQ.trim()) return;
                                                    const k = 'stg_' + editingStage.stage_number + '_' + (stageEditor.fields.length + 1);
                                                    setStageEditor({ ...stageEditor, fields: [...stageEditor.fields, { key: k, type: newStageQType, label: newStageQ.trim(), required: true }] });
                                                    setNewStageQ('');
                                                }}
                                                className="col-span-2 rounded-lg bg-[#E8F3EB] text-[#144D29] text-xs font-bold"
                                            >
                                                + Field
                                            </button>
                                        </div>
                                    </div>

                                    <button type="submit" className="w-full py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-xs font-bold">
                                        Simpan Konten, Form &amp; Akses Tahap Ini
                                    </button>
                                </form>
                            ) : (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        stageForm.post(`/studio/${form.id}/stages`, { onSuccess: () => stageForm.reset() });
                                    }}
                                    className="rounded-2xl bg-white border border-slate-200 p-5 space-y-3"
                                >
                                    <h3 className="font-bold text-sm text-slate-900">Tambah Tahap Workflow Baru</h3>
                                    <p className="text-[11px] text-slate-500">Klik <strong>Edit Konten &amp; Akses</strong> pada tahap di kiri untuk mengisi teks editor, tombol materi, formulir lanjutan, serta pengaturan Umum / Privat.</p>
                                    <input
                                        value={stageForm.data.name}
                                        onChange={(e) => stageForm.setData('name', e.target.value)}
                                        placeholder="Nama tahap (misal: STEP 05 — Pengumuman & Onboarding)"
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
                            )}
                        </div>
                    </div>
                )}

                {/* TAB 4: SUBMISSION MANAGER + REVIEW & AUTO-EMAIL TRACKING */}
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
                                            <div className="flex flex-wrap gap-3 mt-1.5 text-xs font-mono">
                                                <a href={`/submissions/${sub.id}/pdf-bundle`} target="_blank" rel="noreferrer" className="px-2.5 py-1 rounded-lg bg-[#144D29] text-[#BEF264] font-sans font-bold hover:bg-[#0D381E]">
                                                    📄 Unduh 1 PDF Lengkap (Tergabung)
                                                </a>
                                                <a href={`/track/${sub.submission_code}/${sub.access_token}`} target="_blank" rel="noreferrer" className="text-[#144D29] underline font-bold self-center">
                                                    📦 Link Tracking Paket ↗
                                                </a>
                                                {sub.status === 'stage_unlocked' && (
                                                    <a href={`/s/${sub.submission_code}/${sub.access_token}`} target="_blank" rel="noreferrer" className="text-indigo-700 underline self-center">
                                                        Link Form Lanjutan ↗
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2 shrink-0">
                                            <button onClick={() => review(sub.id, 'approved')} className="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-bold inline-flex items-center gap-1">
                                                <CheckCircle2 className="w-3.5 h-3.5" /> Lolos &amp; Kirim Email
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

                {/* TAB 5: MONITOR DRAFT PESERTA (SILENT AUTO-DRAFT & USER SAVED DRAFT) */}
                {tab === 'drafts' && (
                    <div className="space-y-3">
                        {(form.drafts ?? []).length === 0 ? (
                            <div className="rounded-2xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                                Belum ada draft peserta yang tersimpan (baik auto-draft maupun draft simpanan user).
                            </div>
                        ) : (
                            form.drafts.map((d) => (
                                <div key={d.id} className="rounded-2xl bg-white border border-slate-200 p-5 space-y-2.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase ${
                                                d.is_silent
                                                    ? 'bg-slate-100 text-slate-700'
                                                    : 'bg-amber-100 text-amber-900'
                                            }`}>
                                                {d.is_silent ? 'Auto-Draft (Diam-diam)' : 'Draft Disimpan User'}
                                            </span>
                                            <span className="font-bold text-sm text-slate-900">{d.submitter_name || '(Belum isi nama)'}</span>
                                            <span className="text-xs text-slate-500">{d.submitter_email || '(Belum isi email)'}</span>
                                        </div>
                                        <div className="flex items-center gap-3 text-xs">
                                            <span className="font-bold text-[#144D29]">Progres {d.progress_percent}%</span>
                                            <a
                                                href={`/f/${form.slug}?draft=${d.draft_token}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-indigo-700 underline font-semibold"
                                            >
                                                Link Lanjut Draft ↗
                                            </a>
                                        </div>
                                    </div>
                                    <div className="rounded-xl bg-[#F4F6F3] p-3 text-xs text-slate-700 break-words">
                                        {JSON.stringify(d.answers_json ?? {})}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {/* TAB 6: STATISTIK & ANALITIK KLIK FORM */}
                {tab === 'analytics' && (
                    <div className="space-y-5">
                        {/* 5 KPI Cards */}
                        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
                            <div className="rounded-2xl bg-white border border-slate-200 p-4">
                                <p className="text-[11px] font-bold uppercase text-slate-500">Total Klik / Buka</p>
                                <p className="text-2xl font-extrabold text-[#0D381E] mt-1">{analytics.total_views ?? 0}</p>
                                <p className="text-[11px] text-emerald-700 mt-0.5">Hari ini: {analytics.views_today ?? 0}</p>
                            </div>
                            <div className="rounded-2xl bg-white border border-slate-200 p-4">
                                <p className="text-[11px] font-bold uppercase text-slate-500">Pengunjung Unik</p>
                                <p className="text-2xl font-extrabold text-[#0D381E] mt-1">{analytics.unique_visitors ?? 0}</p>
                                <p className="text-[11px] text-slate-500 mt-0.5">Perangkat berbeda</p>
                            </div>
                            <div className="rounded-2xl bg-white border border-slate-200 p-4">
                                <p className="text-[11px] font-bold uppercase text-slate-500">Berhasil Submit</p>
                                <p className="text-2xl font-extrabold text-[#144D29] mt-1">{analytics.submissions_count ?? 0}</p>
                                <p className="text-[11px] text-slate-500 mt-0.5">Jawaban masuk</p>
                            </div>
                            <div className="rounded-2xl bg-white border border-slate-200 p-4">
                                <p className="text-[11px] font-bold uppercase text-slate-500">Draft Aktif</p>
                                <p className="text-2xl font-extrabold text-amber-700 mt-1">{analytics.drafts_count ?? 0}</p>
                                <p className="text-[11px] text-slate-500 mt-0.5">Belum kirim final</p>
                            </div>
                            <div className="rounded-2xl bg-[#0D381E] text-white border border-[#144D29] p-4 col-span-2 sm:col-span-1">
                                <p className="text-[11px] font-bold uppercase text-[#BEF264]">Conversion Rate</p>
                                <p className="text-2xl font-extrabold text-white mt-1">{analytics.conversion_rate ?? 0}%</p>
                                <p className="text-[11px] text-emerald-200 mt-0.5">Submit / Total Klik</p>
                            </div>
                        </div>

                        <div className="grid lg:grid-cols-12 gap-5">
                            {/* 7-Day Traffic Bar Chart */}
                            <div className="lg:col-span-7 rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
                                <h3 className="text-sm font-bold text-[#0D381E]">Tren Klik &amp; Pengiriman (7 Hari Terakhir)</h3>
                                <div className="space-y-2.5">
                                    {(() => {
                                        const rows = analytics.daily_7d ?? [];
                                        const maxVal = Math.max(1, ...rows.map((r) => r.views));
                                        return rows.map((r) => (
                                            <div key={r.date} className="grid grid-cols-12 items-center gap-2 text-xs">
                                                <span className="col-span-2 font-mono text-slate-500">{r.date}</span>
                                                <div className="col-span-7 h-5 bg-slate-100 rounded-lg overflow-hidden flex items-center">
                                                    <div
                                                        className="h-full bg-[#144D29] rounded-lg transition-all"
                                                        style={{ width: `${Math.max(r.views > 0 ? 6 : 0, Math.round((r.views / maxVal) * 100))}%` }}
                                                    />
                                                </div>
                                                <span className="col-span-3 text-right font-semibold text-slate-700">
                                                    {r.views} klik · <span className="text-emerald-700">{r.submissions} sub</span>
                                                </span>
                                            </div>
                                        ));
                                    })()}
                                </div>
                            </div>

                            {/* Devices & Referrers */}
                            <div className="lg:col-span-5 space-y-5">
                                <div className="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                                    <h3 className="text-sm font-bold text-[#0D381E]">Perangkat Pengunjung</h3>
                                    <div className="grid grid-cols-3 gap-2.5 text-center">
                                        <div className="rounded-xl bg-[#F4F8F5] p-3">
                                            <p className="text-[11px] text-slate-500">Mobile (HP)</p>
                                            <p className="text-lg font-extrabold text-[#144D29]">{analytics.devices?.mobile ?? 0}</p>
                                        </div>
                                        <div className="rounded-xl bg-[#F4F8F5] p-3">
                                            <p className="text-[11px] text-slate-500">Desktop</p>
                                            <p className="text-lg font-extrabold text-[#0D381E]">{analytics.devices?.desktop ?? 0}</p>
                                        </div>
                                        <div className="rounded-xl bg-[#F4F8F5] p-3">
                                            <p className="text-[11px] text-slate-500">Tablet</p>
                                            <p className="text-lg font-extrabold text-slate-700">{analytics.devices?.tablet ?? 0}</p>
                                        </div>
                                    </div>
                                </div>

                                <div className="rounded-2xl bg-white border border-slate-200 p-5 space-y-2.5">
                                    <h3 className="text-sm font-bold text-[#0D381E]">Sumber Trafik / Referrer Teratas</h3>
                                    {(analytics.top_referrers ?? []).length === 0 ? (
                                        <p className="text-xs text-slate-400">Belum ada data kunjungan.</p>
                                    ) : (
                                        <div className="divide-y divide-slate-100 text-xs">
                                            {(analytics.top_referrers ?? []).map((rf) => (
                                                <div key={rf.source} className="py-2 flex items-center justify-between">
                                                    <span className="font-medium text-slate-700 truncate pr-3">{rf.source}</span>
                                                    <span className="font-bold text-[#144D29] shrink-0">{rf.total} klik</span>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </FormLayout>
    );
}
