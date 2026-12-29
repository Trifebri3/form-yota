import React from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import FormLayout from '../Layouts/FormLayout';
import { ExternalLink, Layers, Plus, Sparkles, Trash2 } from 'lucide-react';

export default function Dashboard({ forms = [], templates = [], stats = {} }) {
    const { props } = usePage();
    const user = props.auth?.user ?? null;
    const demoAuthEnabled = Boolean(props.demoAuthEnabled);

    const createForm = useForm({
        title: '',
        category: 'Recruitment',
        project_scope: 'SIYOTA Internal',
        template_id: '',
    });

    if (!user) {
        return (
            <FormLayout>
                <Head title="SIYOTA FORM — Modular Form & Workflow Engine" />
                <div className="rounded-3xl bg-gradient-to-br from-[#0D381E] to-[#1D6B3B] text-white p-8 sm:p-11 space-y-5 shadow-lg">
                    <span className="inline-block px-3 py-1 rounded-full bg-white/15 text-xs font-bold">SIYOTA INTERNAL · FORM &amp; WORKFLOW ENGINE</span>
                    <h1 className="text-3xl font-extrabold">Modular Form Builder, Conditional Logic &amp; Multi-Step Approval</h1>
                    <p className="text-sm text-emerald-100/90 leading-relaxed">
                        Bukan sekadar Google Forms — bangun alur seleksi bertahap dengan satu <strong>Submission ID</strong> terpadu, versioning formulir, review multi-tahap, ekspor CSV, dan integrasi short link <strong>p.siyota.or.id</strong>.
                    </p>
                    <div className="flex flex-wrap gap-3">
                        <a href="/auth/login" className="px-6 py-3 rounded-xl bg-white text-[#0D381E] text-sm font-bold">Masuk dengan Google (YOTA ID) →</a>
                        {demoAuthEnabled && (
                            <button onClick={() => router.post('/auth/demo-login')} className="px-5 py-3 rounded-xl bg-white/15 border border-white/25 text-sm font-semibold">Demo Lokal</button>
                        )}
                    </div>
                </div>
            </FormLayout>
        );
    }

    const useTemplate = (tpl) => {
        router.post('/forms', {
            template_id: tpl.id,
            title: `${tpl.name} (${new Date().getFullYear()})`,
            category: tpl.category,
            project_scope: 'SIYOTA Internal',
        });
    };

    return (
        <FormLayout>
            <Head title="SIYOTA FORM Studio" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">SIYOTA Form &amp; Workflow Engine</h1>
                    <p className="text-sm text-slate-600">Kelola formulir modular, multi-step workflow, conditional logic, dan persetujuan peserta.</p>
                </div>

                <div className="grid grid-cols-3 gap-4">
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Formulir Aktif</p>
                        <p className="text-2xl font-extrabold text-slate-900 mt-1">{stats.total_forms ?? 0}</p>
                    </div>
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Total Submission</p>
                        <p className="text-2xl font-extrabold text-[#144D29] mt-1">{stats.total_submissions ?? 0}</p>
                    </div>
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Menunggu Review</p>
                        <p className="text-2xl font-extrabold text-amber-600 mt-1">{stats.pending_reviews ?? 0}</p>
                    </div>
                </div>

                {/* Quick Create Form */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        createForm.post('/forms');
                    }}
                    className="rounded-2xl bg-white border border-slate-200/80 p-5 grid md:grid-cols-4 gap-3 items-end"
                >
                    <div className="md:col-span-2">
                        <label className="text-xs font-bold text-slate-600">Nama Formulir / Program Baru</label>
                        <input
                            value={createForm.data.title}
                            onChange={(e) => createForm.setData('title', e.target.value)}
                            placeholder="Contoh: Rekrutmen Volunteer YOTA Jaga Bencana"
                            className="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label className="text-xs font-bold text-slate-600">Kategori</label>
                        <select
                            value={createForm.data.category}
                            onChange={(e) => createForm.setData('category', e.target.value)}
                            className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            {['Recruitment', 'Registration', 'Organization', 'Project', 'Evaluation', 'Survey', 'Research', 'Administration', 'Monitoring', 'Assessment'].map((c) => (
                                <option key={c} value={c}>{c}</option>
                            ))}
                        </select>
                    </div>
                    <button type="submit" disabled={createForm.processing} className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E]">
                        <Plus className="w-4 h-4" /> Buat Formulir
                    </button>
                </form>

                {/* Existing Forms */}
                <section className="space-y-3">
                    <h2 className="font-bold text-slate-900 flex items-center gap-2">
                        <Layers className="w-4 h-4 text-[#144D29]" /> Daftar Formulir &amp; Workflow ({forms.length})
                    </h2>
                    <div className="grid md:grid-cols-2 gap-4">
                        {forms.map((f) => (
                            <div key={f.id} className="rounded-2xl bg-white border border-slate-200/80 p-5 flex flex-col justify-between gap-4">
                                <div>
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#144D29] text-[11px] font-bold">{f.category}</span>
                                        <span className="text-xs font-mono text-slate-400">v{f.latest_version?.version_number ?? 1} · {f.workflow?.stages?.length ?? 0} tahap</span>
                                    </div>
                                    <h3 className="font-bold text-lg text-slate-900 mt-2">{f.title}</h3>
                                    <p className="text-xs text-slate-500 mt-1">{f.description}</p>
                                    {f.short_url && <p className="text-xs font-mono text-[#144D29] mt-2">Short Link: {f.short_url}</p>}
                                </div>
                                <div className="flex items-center justify-between pt-3 border-t border-slate-100">
                                    <span className="text-xs font-bold text-slate-700">{f.submissions_count} Submission</span>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (window.confirm(`Hapus formulir "${f.title}" beserta seluruh tahapan dan datanya? Tindakan ini tidak dapat dibatalkan.`)) {
                                                    router.delete(`/forms/${f.id}`, { preserveScroll: true });
                                                }
                                            }}
                                            title="Hapus formulir"
                                            className="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 transition"
                                        >
                                            <Trash2 className="w-3.5 h-3.5" />
                                        </button>
                                        <a href={`/f/${f.slug}`} target="_blank" rel="noreferrer" className="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 inline-flex items-center gap-1">
                                            Form Publik <ExternalLink className="w-3.5 h-3.5" />
                                        </a>
                                        <Link href={`/studio/${f.id}`} className="px-3.5 py-1.5 rounded-lg bg-[#144D29] text-white text-xs font-bold">
                                            Buka Studio →
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>

                {/* 10-Category Template Library */}
                <section className="space-y-3">
                    <h2 className="font-bold text-slate-900 flex items-center gap-2">
                        <Sparkles className="w-4 h-4 text-[#144D29]" /> Pustaka Template SIYOTA ({templates.length} Kategori)
                    </h2>
                    <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        {templates.map((tpl) => (
                            <div key={tpl.id} className="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col justify-between gap-3">
                                <div>
                                    <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-600">{tpl.category}</span>
                                    <h3 className="font-bold text-sm text-slate-900 mt-1.5">{tpl.name}</h3>
                                    <p className="text-xs text-slate-500 mt-1">{tpl.description}</p>
                                </div>
                                <button
                                    onClick={() => useTemplate(tpl)}
                                    className="w-full py-2 rounded-xl bg-[#E8F3EB] text-[#144D29] text-xs font-bold hover:bg-[#144D29] hover:text-white transition"
                                >
                                    Gunakan Template
                                </button>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </FormLayout>
    );
}
