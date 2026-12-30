import React from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { ExternalLink, FormInput, LogIn, LogOut } from 'lucide-react';

export default function FormLayout({ children }) {
    const { props } = usePage();
    const user = props.auth?.user ?? null;
    const accessUrl = props.accessUrl ?? 'https://access.siyota.or.id';

    if (!user) {
        return (
            <div className="min-h-screen bg-[#F5F6FA] text-slate-900 flex flex-col font-sans">
                <header className="bg-[#1E1B4B] text-white border-b border-indigo-400/20">
                    <div className="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                        <Link href="/" className="flex items-center gap-2.5">
                            <img src="/logo.png" alt="Yota Adiwidya Center" className="h-8 w-auto object-contain brightness-0 invert" />
                            <span className="h-6 w-px bg-white/25" />
                            <div>
                                <div className="flex items-center gap-2">
                                    <p className="font-extrabold tracking-wider text-sm leading-none">FORM</p>
                                    <span className="px-2 py-0.5 rounded-full bg-indigo-500/30 border border-indigo-300/30 text-[9px] font-bold text-indigo-100">
                                        form.siyota.or.id
                                    </span>
                                </div>
                                <p className="text-[10px] text-indigo-200/85 mt-0.5">Formulir &amp; Seleksi Bertahap</p>
                            </div>
                        </Link>
                        <a href="/auth/login" className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-[#1E1B4B] text-xs font-bold hover:bg-indigo-50 transition">
                            <LogIn className="w-4 h-4" /> Masuk YOTA ID
                        </a>
                    </div>
                </header>
                <main className="flex-1 px-4 py-8 max-w-4xl w-full mx-auto">{children}</main>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[#F5F6FA] text-slate-900 md:flex font-sans">
            <aside className="hidden md:flex md:w-[252px] md:flex-col md:fixed md:inset-y-0 bg-[#1E1B4B] text-white border-r border-indigo-950">
                <div className="px-5 pt-6 pb-5 flex items-center gap-2.5 border-b border-white/10">
                    <img src="/logo.png" alt="Yota Adiwidya Center" className="h-9 w-auto max-w-[100px] object-contain brightness-0 invert shrink-0" />
                    <div className="h-7 w-px bg-white/25 shrink-0" />
                    <div className="min-w-0">
                        <div className="flex items-center gap-1.5">
                            <p className="font-extrabold tracking-wider text-base leading-none text-white">FORM</p>
                            <span className="px-1.5 py-0.5 rounded bg-sky-400/20 text-sky-200 text-[9px] font-bold">ENGINE</span>
                        </div>
                        <p className="text-[10px] text-indigo-200/85 mt-0.5 truncate">form.siyota.or.id</p>
                    </div>
                </div>
                <nav className="flex-1 px-3.5 py-4 space-y-1.5">
                    <Link href="/" className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold bg-indigo-600 text-white shadow-xs">
                        <FormInput className="w-[18px] h-[18px]" /> Formulir &amp; Seleksi
                    </Link>
                    <a href={accessUrl} className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-indigo-100/80 hover:bg-white/10 hover:text-white transition">
                        <ExternalLink className="w-[18px] h-[18px]" /> Kembali ke Access
                    </a>
                </nav>
                <div className="p-4 border-t border-white/10 space-y-2">
                    <div className="px-3 py-2.5 rounded-xl bg-indigo-950/70 border border-indigo-400/20">
                        <p className="text-[10px] font-bold uppercase tracking-wider text-sky-300">SIYOTA FORM Studio</p>
                        <p className="text-xs font-bold truncate mt-0.5">{user.full_name}</p>
                        <p className="text-[11px] font-mono text-indigo-200">{user.yota_id}</p>
                    </div>
                    <button onClick={() => router.post('/auth/logout')} className="w-full flex items-center justify-center gap-2 py-2 rounded-xl text-xs text-indigo-200 hover:bg-white/10 transition">
                        <LogOut className="w-3.5 h-3.5" /> Keluar
                    </button>
                </div>
            </aside>

            <div className="flex-1 md:pl-[252px] flex flex-col min-h-screen">
                <header className="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-indigo-100 px-4 py-2.5 md:px-8 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2.5">
                        <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-[#1E1B4B] text-[11px] font-extrabold tracking-wide">
                            SIYOTA FORM
                        </span>
                        <span className="hidden sm:inline text-xs font-medium text-slate-500">
                            Formulir Pendaftaran &amp; Seleksi Bertahap · <span className="font-mono text-indigo-700">form.siyota.or.id</span>
                        </span>
                    </div>
                    <div className="flex items-center gap-2">
                        <a href={accessUrl} className="md:hidden px-2.5 py-1 rounded-lg bg-indigo-50 text-[#1E1B4B] text-[11px] font-bold">
                            Access ↗
                        </a>
                        <span className="text-xs font-bold text-slate-700 hidden sm:inline">{user.full_name}</span>
                    </div>
                </header>

                <main className="flex-1 px-4 py-6 md:px-8 max-w-6xl w-full mx-auto">
                    {props.flash?.success && (
                        <div className="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-[#144D29] font-medium">
                            {props.flash.success}
                        </div>
                    )}
                    {props.flash?.error && (
                        <div className="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium">
                            {props.flash.error}
                        </div>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
