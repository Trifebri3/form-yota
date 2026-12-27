import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';

export default function PublicForm({ mode = 'initial', form, version, stage, submission }) {
    const { props } = usePage();
    const fields = mode === 'continuation' ? (stage?.fields_json ?? []) : (version?.fields_json ?? []);

    const [name, setName] = useState(submission?.submitter_name ?? '');
    const [email, setEmail] = useState(submission?.submitter_email ?? '');
    const [answers, setAnswers] = useState({});
    const [submitting, setSubmitting] = useState(false);

    const isFieldVisible = (field) => {
        if (!field.show_if) return true;
        return answers[field.show_if.field] === field.show_if.equals;
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setSubmitting(true);
        const url = mode === 'continuation'
            ? `/s/${submission.submission_code}/${submission.access_token}`
            : `/f/${form.slug}`;

        const payload = mode === 'continuation'
            ? { answers }
            : { submitter_name: name, submitter_email: email, answers };

        router.post(url, payload, {
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <div className="min-h-screen bg-[#F4F6F3] py-8 px-4 font-sans">
            <Head title={form.title} />
            <div className="max-w-2xl mx-auto space-y-5">
                <div className="rounded-3xl bg-[#0D381E] text-white p-7 space-y-3 shadow-md">
                    <div className="flex items-center gap-2.5">
                        <img src="/logo.png" alt="Yota Adiwidya Center" className="h-8 w-auto object-contain brightness-0 invert" />
                        <span className="h-5 w-px bg-white/25" />
                        <span className="text-xs font-extrabold tracking-wider">SIYOTA FORM</span>
                    </div>
                    <h1 className="text-2xl font-extrabold">{form.title}</h1>
                    <p className="text-xs text-emerald-100/90 leading-relaxed">{form.description}</p>
                    {stage && (
                        <span className="inline-block px-3 py-1 rounded-full bg-white/15 text-xs font-bold">
                            {stage.name}
                        </span>
                    )}
                </div>

                {props.flash?.success && (
                    <div className="rounded-2xl bg-emerald-50 border border-emerald-300 p-5 text-sm text-[#144D29] space-y-1">
                        <p className="font-bold">{props.flash.success}</p>
                        {props.flash?.submission_code && (
                            <p className="font-mono text-xs">Submission ID: <strong>{props.flash.submission_code}</strong></p>
                        )}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8 space-y-5 shadow-2xs">
                    {mode === 'continuation' ? (
                        <div className="rounded-2xl bg-[#F4F6F3] p-4 text-xs text-slate-700">
                            <p className="font-bold text-[#144D29]">Identitas Terhubung Otomatis ({submission.submission_code})</p>
                            <p className="mt-0.5">{submission.submitter_name} · {submission.submitter_email}</p>
                        </div>
                    ) : (
                        <div className="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                                <input
                                    type="text"
                                    value={name}
                                    onChange={(e) => setName(e.target.value)}
                                    required
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1">Email Aktif *</label>
                                <input
                                    type="email"
                                    value={email}
                                    onChange={(e) => setEmail(e.target.value)}
                                    required
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            </div>
                        </div>
                    )}

                    {fields.filter(isFieldVisible).map((f) => (
                        <div key={f.key} className="space-y-1.5">
                            <label className="block text-xs font-bold text-slate-800">
                                {f.label} {f.required && <span className="text-rose-600">*</span>}
                            </label>

                            {f.type === 'long_text' ? (
                                <textarea
                                    rows={3}
                                    required={f.required}
                                    value={answers[f.key] ?? ''}
                                    onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            ) : f.type === 'dropdown' ? (
                                <select
                                    required={f.required}
                                    value={answers[f.key] ?? ''}
                                    onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-white"
                                >
                                    <option value="">-- Pilih --</option>
                                    {(f.options ?? []).map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </select>
                            ) : f.type === 'agreement' ? (
                                <label className="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        required={f.required}
                                        checked={Boolean(answers[f.key])}
                                        onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.checked })}
                                    />
                                    <span>Ya, saya menyetujui pernyataan ini.</span>
                                </label>
                            ) : (
                                <input
                                    type={f.type === 'number' || f.type === 'rating' ? 'number' : f.type === 'date' ? 'date' : 'text'}
                                    required={f.required}
                                    value={answers[f.key] ?? ''}
                                    onChange={(e) => setAnswers({ ...answers, [f.key]: e.target.value })}
                                    className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                                />
                            )}
                        </div>
                    ))}

                    <button
                        type="submit"
                        disabled={submitting}
                        className="w-full py-3 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E] transition"
                    >
                        {submitting ? 'Mengirim...' : 'Kirim Formulir →'}
                    </button>
                </form>
            </div>
        </div>
    );
}
