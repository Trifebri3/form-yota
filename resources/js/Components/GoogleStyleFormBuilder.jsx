import React, { useState } from 'react';
import {
    ArrowDown,
    ArrowUp,
    ChevronDown,
    ChevronUp,
    Copy,
    Layers,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';

const QUESTION_TYPES = [
    { value: 'short_text', label: 'Jawaban Singkat' },
    { value: 'long_text', label: 'Paragraf (Teks Panjang)' },
    { value: 'radio', label: 'Pilihan Ganda (Radio)' },
    { value: 'dropdown', label: 'Dropdown (Daftar Pilihan)' },
    { value: 'file', label: 'Upload File (PDF / Foto / Dokumen)' },
    { value: 'date', label: 'Tanggal' },
    { value: 'email', label: 'Email' },
    { value: 'phone', label: 'Nomor WhatsApp / HP' },
    { value: 'number', label: 'Angka' },
    { value: 'agreement', label: 'Checkbox Pernyataan' },
];

function makeKey(prefix, label, count) {
    const slug = (label || prefix)
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_|_$/g, '')
        .slice(0, 32);
    return `${slug || prefix}_${count}_${Math.random().toString(36).slice(2, 5)}`;
}

export default function GoogleStyleFormBuilder({
    fields = [],
    onChange,
    onSave,
    saving = false,
    saveLabel = 'Simpan Formulir',
    emptyHint = 'Belum ada pertanyaan. Klik "+ Tambah Pertanyaan" atau "+ Tambah Bagian (Section)" di bawah ini.',
}) {
    const [activeIdx, setActiveIdx] = useState(fields.length > 0 ? 0 : null);
    const [expandedAdvanced, setExpandedAdvanced] = useState({});
    const [dirty, setDirty] = useState(false);

    const commit = (nextFields, nextActive = activeIdx) => {
        onChange(nextFields);
        setActiveIdx(nextActive);
        setDirty(true);
    };

    const updateField = (idx, patch) => {
        const next = fields.map((f, i) => (i === idx ? { ...f, ...patch } : f));
        commit(next, idx);
    };

    const addQuestion = (afterIdx = null) => {
        const insertAt = afterIdx !== null ? afterIdx + 1 : fields.length;
        const newItem = {
            key: makeKey('pertanyaan', 'pertanyaan', fields.length + 1),
            type: 'short_text',
            label: 'Pertanyaan Baru',
            required: true,
        };
        const next = [...fields.slice(0, insertAt), newItem, ...fields.slice(insertAt)];
        commit(next, insertAt);
    };

    const addSection = (afterIdx = null) => {
        const insertAt = afterIdx !== null ? afterIdx + 1 : fields.length;
        const sectionCount = fields.filter((f) => f.type === 'section').length + 1;
        const newItem = {
            key: makeKey('bagian', `bagian_${sectionCount}`, fields.length + 1),
            type: 'section',
            label: `Bagian ${sectionCount} — Judul Bagian`,
            description: '',
            required: false,
        };
        const next = [...fields.slice(0, insertAt), newItem, ...fields.slice(insertAt)];
        commit(next, insertAt);
    };

    const duplicateField = (idx) => {
        const src = fields[idx];
        const copy = {
            ...src,
            key: makeKey(src.type === 'section' ? 'bagian' : 'field', src.label, fields.length + 1),
            label: `${src.label} (Salinan)`,
            options: src.options ? [...src.options] : undefined,
        };
        const next = [...fields.slice(0, idx + 1), copy, ...fields.slice(idx + 1)];
        commit(next, idx + 1);
    };

    const removeField = (idx) => {
        const next = fields.filter((_, i) => i !== idx);
        const nextActive = next.length === 0 ? null : Math.min(idx, next.length - 1);
        commit(next, nextActive);
    };

    const moveField = (idx, dir) => {
        const target = idx + dir;
        if (target < 0 || target >= fields.length) return;
        const next = [...fields];
        [next[idx], next[target]] = [next[target], next[idx]];
        commit(next, target);
    };

    const handleSave = () => {
        onSave(fields);
        setDirty(false);
    };

    // Hitung nomor bagian (Section 1, Section 2, ...)
    let sectionCounter = 0;

    return (
        <div className="max-w-3xl mx-auto space-y-4">
            {/* Bar Aksi Atas: Tambah Pertanyaan, Tambah Bagian, Simpan */}
            <div className="sticky top-3 z-20 rounded-2xl bg-white/95 backdrop-blur border border-slate-200 shadow-sm px-4 py-3 flex flex-wrap items-center justify-between gap-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => addQuestion(activeIdx)}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#E8F3EB] hover:bg-[#d5ebd9] text-[#0D381E] text-xs font-bold transition"
                    >
                        <Plus className="w-4 h-4" /> Tambah Pertanyaan
                    </button>
                    <button
                        type="button"
                        onClick={() => addSection(activeIdx)}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition"
                    >
                        <Layers className="w-4 h-4" /> Tambah Bagian (Section)
                    </button>
                </div>

                <button
                    type="button"
                    onClick={handleSave}
                    disabled={saving}
                    className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white transition ${
                        dirty ? 'bg-[#144D29] hover:bg-[#0D381E] ring-2 ring-[#BEF264]' : 'bg-[#144D29] hover:bg-[#0D381E]'
                    }`}
                >
                    <Save className="w-3.5 h-3.5" /> {saving ? 'Menyimpan...' : saveLabel}
                </button>
            </div>

            {/* Daftar Kartu Pertanyaan & Bagian (Ala Google Forms) */}
            {fields.length === 0 ? (
                <div className="rounded-2xl bg-white border border-dashed border-slate-300 p-10 text-center space-y-4">
                    <p className="text-sm font-semibold text-slate-600">{emptyHint}</p>
                    <div className="flex flex-wrap justify-center gap-2">
                        <button
                            type="button"
                            onClick={() => addQuestion(null)}
                            className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-bold"
                        >
                            <Plus className="w-4 h-4" /> Tambah Pertanyaan Pertama
                        </button>
                        <button
                            type="button"
                            onClick={() => addSection(null)}
                            className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-800 text-xs font-bold"
                        >
                            <Layers className="w-4 h-4" /> Tambah Bagian (Section)
                        </button>
                    </div>
                </div>
            ) : (
                <div className="space-y-3.5">
                    {fields.map((f, idx) => {
                        const isActive = activeIdx === idx;
                        const isSection = f.type === 'section';
                        if (isSection) sectionCounter += 1;
                        const currentSectionNum = sectionCounter;
                        const hasOptions = ['radio', 'dropdown', 'checkbox'].includes(f.type);
                        const advOpen = Boolean(expandedAdvanced[idx]);

                        if (isSection) {
                            return (
                                <div
                                    key={`${f.key}-${idx}`}
                                    onClick={() => setActiveIdx(idx)}
                                    className={`rounded-2xl bg-white border overflow-hidden transition cursor-pointer ${
                                        isActive
                                            ? 'border-[#144D29] ring-2 ring-[#144D29]/15 shadow-sm'
                                            : 'border-slate-200 hover:border-slate-300'
                                    }`}
                                >
                                    <div className="bg-[#144D29] text-white px-5 py-2 flex items-center justify-between">
                                        <span className="text-[11px] font-extrabold uppercase tracking-wider">
                                            Bagian {currentSectionNum} (Section)
                                        </span>
                                        <div className="flex items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); moveField(idx, -1); }}
                                                disabled={idx === 0}
                                                className="p-1 rounded hover:bg-white/15 disabled:opacity-30"
                                                title="Pindah ke atas"
                                            >
                                                <ArrowUp className="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); moveField(idx, 1); }}
                                                disabled={idx === fields.length - 1}
                                                className="p-1 rounded hover:bg-white/15 disabled:opacity-30"
                                                title="Pindah ke bawah"
                                            >
                                                <ArrowDown className="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); removeField(idx); }}
                                                className="p-1 rounded hover:bg-rose-500/80"
                                                title="Hapus bagian"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                    <div className="p-5 space-y-2.5">
                                        <input
                                            type="text"
                                            value={f.label ?? ''}
                                            onChange={(e) => updateField(idx, { label: e.target.value })}
                                            placeholder="Judul Bagian (misal: A. DATA DIRI)"
                                            className="w-full text-lg font-extrabold text-slate-900 border-b border-transparent focus:border-[#144D29] focus:outline-none pb-1"
                                        />
                                        <textarea
                                            rows={2}
                                            value={f.description ?? ''}
                                            onChange={(e) => updateField(idx, { description: e.target.value })}
                                            placeholder="Deskripsi singkat bagian ini (opsional)..."
                                            className="w-full text-xs text-slate-600 bg-slate-50 rounded-xl border border-slate-200 px-3 py-2 focus:outline-none focus:border-[#144D29]"
                                        />
                                    </div>
                                </div>
                            );
                        }

                        return (
                            <div
                                key={`${f.key}-${idx}`}
                                onClick={() => setActiveIdx(idx)}
                                className={`rounded-2xl bg-white border transition ${
                                    isActive
                                        ? 'border-[#144D29] border-l-4 shadow-sm'
                                        : 'border-slate-200 hover:border-slate-300 cursor-pointer'
                                }`}
                            >
                                <div className="p-5 space-y-4">
                                    {/* Baris Utama: Pertanyaan + Jenis Jawaban */}
                                    <div className="grid sm:grid-cols-12 gap-3 items-start">
                                        <div className="sm:col-span-8">
                                            <input
                                                type="text"
                                                value={f.label ?? ''}
                                                onChange={(e) => updateField(idx, { label: e.target.value })}
                                                placeholder="Tulis pertanyaan di sini..."
                                                className="w-full rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#144D29] px-3.5 py-2.5 text-sm font-bold text-slate-900 focus:outline-none"
                                            />
                                        </div>
                                        <div className="sm:col-span-4">
                                            <select
                                                value={f.type ?? 'short_text'}
                                                onChange={(e) => {
                                                    const newType = e.target.value;
                                                    const patch = { type: newType };
                                                    if (['radio', 'dropdown'].includes(newType) && (!f.options || f.options.length === 0)) {
                                                        patch.options = ['Opsi 1', 'Opsi 2'];
                                                    }
                                                    updateField(idx, patch);
                                                }}
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-[#144D29] focus:outline-none"
                                            >
                                                {QUESTION_TYPES.map((t) => (
                                                    <option key={t.value} value={t.value}>{t.label}</option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>

                                    {/* Preview / Editor Opsi untuk Pilihan Ganda & Dropdown */}
                                    {hasOptions && (
                                        <div className="space-y-2 pl-1">
                                            {(f.options ?? []).map((opt, optIdx) => (
                                                <div key={optIdx} className="flex items-center gap-2">
                                                    <span className="w-4 h-4 rounded-full border-2 border-slate-300 shrink-0" />
                                                    <input
                                                        type="text"
                                                        value={opt}
                                                        onChange={(e) => {
                                                            const nextOpts = [...(f.options ?? [])];
                                                            nextOpts[optIdx] = e.target.value;
                                                            updateField(idx, { options: nextOpts });
                                                        }}
                                                        placeholder={`Opsi ${optIdx + 1}`}
                                                        className="flex-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-800 focus:border-[#144D29] focus:outline-none"
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            const nextOpts = (f.options ?? []).filter((_, i) => i !== optIdx);
                                                            updateField(idx, { options: nextOpts });
                                                        }}
                                                        className="text-xs font-bold text-slate-400 hover:text-rose-600 px-2 py-1"
                                                        title="Hapus opsi"
                                                    >
                                                        ×
                                                    </button>
                                                </div>
                                            ))}
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    const nextOpts = [...(f.options ?? []), `Opsi ${(f.options?.length ?? 0) + 1}`];
                                                    updateField(idx, { options: nextOpts });
                                                }}
                                                className="inline-flex items-center gap-1 text-xs font-bold text-[#144D29] hover:underline pt-1"
                                            >
                                                <Plus className="w-3.5 h-3.5" /> Tambah Opsi
                                            </button>
                                        </div>
                                    )}

                                    {/* Preview singkat untuk tipe lain */}
                                    {!hasOptions && isActive && (
                                        <div className="grid sm:grid-cols-2 gap-2.5">
                                            <input
                                                type="text"
                                                value={f.placeholder ?? ''}
                                                onChange={(e) => updateField(idx, { placeholder: e.target.value })}
                                                placeholder="Contoh isian / placeholder (opsional)"
                                                className="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 focus:border-[#144D29] focus:outline-none"
                                            />
                                            <input
                                                type="text"
                                                value={f.description ?? ''}
                                                onChange={(e) => updateField(idx, { description: e.target.value })}
                                                placeholder="Keterangan singkat di bawah pertanyaan (opsional)"
                                                className="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 focus:border-[#144D29] focus:outline-none"
                                            />
                                        </div>
                                    )}

                                    {/* Pengaturan Lanjutan (Link Template & Logika Bersyarat) — terlipat agar rapi */}
                                    {isActive && (
                                        <div>
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    setExpandedAdvanced((prev) => ({ ...prev, [idx]: !prev[idx] }));
                                                }}
                                                className="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-[#144D29]"
                                            >
                                                {advOpen ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
                                                Pengaturan Lanjutan (Link Template &amp; Kondisi)
                                            </button>

                                            {advOpen && (
                                                <div className="mt-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                                    <div className="grid sm:grid-cols-2 gap-2">
                                                        <input
                                                            type="text"
                                                            value={f.help_label ?? ''}
                                                            onChange={(e) => updateField(idx, { help_label: e.target.value })}
                                                            placeholder="Judul tombol template (opsional)"
                                                            className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs"
                                                        />
                                                        <input
                                                            type="url"
                                                            value={f.help_url ?? ''}
                                                            onChange={(e) => updateField(idx, { help_url: e.target.value })}
                                                            placeholder="URL link template (https://...)"
                                                            className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs"
                                                        />
                                                    </div>
                                                    <div className="grid sm:grid-cols-2 gap-2">
                                                        <input
                                                            type="text"
                                                            value={f.show_if?.field ?? ''}
                                                            onChange={(e) => {
                                                                const val = e.target.value;
                                                                updateField(idx, {
                                                                    show_if: val ? { field: val, equals: f.show_if?.equals ?? '' } : undefined,
                                                                });
                                                            }}
                                                            placeholder="Tampilkan hanya jika key field..."
                                                            className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs"
                                                        />
                                                        <input
                                                            type="text"
                                                            value={f.show_if?.equals ?? ''}
                                                            onChange={(e) => {
                                                                const eq = e.target.value;
                                                                if (f.show_if?.field) {
                                                                    updateField(idx, { show_if: { field: f.show_if.field, equals: eq } });
                                                                }
                                                            }}
                                                            placeholder="...bernilai sama dengan"
                                                            className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs"
                                                        />
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    )}

                                    {/* Bar Bawah Kartu (Ala Google Forms: Pindah, Duplikat, Hapus, Wajib Diisi) */}
                                    <div className="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); moveField(idx, -1); }}
                                                disabled={idx === 0}
                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
                                                title="Geser ke atas"
                                            >
                                                <ArrowUp className="w-4 h-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); moveField(idx, 1); }}
                                                disabled={idx === fields.length - 1}
                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
                                                title="Geser ke bawah"
                                            >
                                                <ArrowDown className="w-4 h-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); duplicateField(idx); }}
                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100"
                                                title="Duplikat pertanyaan"
                                            >
                                                <Copy className="w-4 h-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={(e) => { e.stopPropagation(); removeField(idx); }}
                                                className="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"
                                                title="Hapus pertanyaan"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        </div>

                                        <label
                                            onClick={(e) => e.stopPropagation()}
                                            className="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none"
                                        >
                                            <span>Wajib diisi</span>
                                            <input
                                                type="checkbox"
                                                checked={f.required !== false}
                                                onChange={(e) => updateField(idx, { required: e.target.checked })}
                                                className="w-4 h-4 accent-[#144D29]"
                                            />
                                        </label>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            {/* Tombol Cepat di Bagian Bawah */}
            {fields.length > 0 && (
                <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => addQuestion(fields.length - 1)}
                            className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-[#144D29] text-slate-800 text-xs font-bold"
                        >
                            <Plus className="w-4 h-4 text-[#144D29]" /> Tambah Pertanyaan
                        </button>
                        <button
                            type="button"
                            onClick={() => addSection(fields.length - 1)}
                            className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-[#144D29] text-slate-800 text-xs font-bold"
                        >
                            <Layers className="w-4 h-4 text-[#144D29]" /> Tambah Bagian (Section)
                        </button>
                    </div>
                    <button
                        type="button"
                        onClick={handleSave}
                        disabled={saving}
                        className="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0D381E] text-white text-xs font-bold"
                    >
                        <Save className="w-4 h-4" /> {saving ? 'Menyimpan...' : saveLabel}
                    </button>
                </div>
            )}
        </div>
    );
}
