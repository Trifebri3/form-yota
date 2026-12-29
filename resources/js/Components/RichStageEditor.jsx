import React, { useEffect, useRef, useState } from 'react';
import { Code2, ImagePlus, Link2, List, ListOrdered, Upload } from 'lucide-react';

export default function RichStageEditor({ formId, value = '', onChange, placeholder = 'Tulis panduan, jadwal, pengumuman, atau sisipkan gambar...' }) {
    const editorRef = useRef(null);
    const fileInputRef = useRef(null);
    const [showHtml, setShowHtml] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [uploadError, setUploadError] = useState('');

    // Sinkronkan konten awal saat pindah tahap yang sedang diedit
    useEffect(() => {
        if (!showHtml && editorRef.current && editorRef.current.innerHTML !== (value || '')) {
            editorRef.current.innerHTML = value || '';
        }
    }, [value, showHtml]);

    const syncChange = () => {
        if (editorRef.current) {
            onChange(editorRef.current.innerHTML);
        }
    };

    const exec = (command, arg = null) => {
        if (showHtml) return;
        editorRef.current?.focus();
        document.execCommand(command, false, arg);
        syncChange();
    };

    const insertLink = () => {
        const url = window.prompt('Masukkan alamat URL tautan (contoh: https://siyota.or.id):');
        if (!url || !url.trim()) return;
        const cleanUrl = url.trim();
        exec('createLink', cleanUrl);
    };

    const insertImageHtml = (src, alt = 'Gambar') => {
        const safeSrc = src.replace(/"/g, '&quot;');
        const safeAlt = alt.replace(/"/g, '&quot;');
        const html = `<figure class="my-3"><img src="${safeSrc}" alt="${safeAlt}" class="rounded-xl border border-slate-200 max-w-full h-auto" /></figure><p><br></p>`;

        if (showHtml) {
            onChange((value || '') + '\n' + html);
            return;
        }

        editorRef.current?.focus();
        document.execCommand('insertHTML', false, html);
        syncChange();
    };

    const insertImageByUrl = () => {
        const url = window.prompt('Masukkan URL gambar (contoh: https://.../gambar.jpg):');
        if (!url || !url.trim()) return;
        insertImageHtml(url.trim());
    };

    const uploadFile = async (file) => {
        if (!file) return;
        setUploadError('');
        setUploading(true);
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('image', file);

            const res = await fetch(`/studio/${formId}/media`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: fd,
                credentials: 'same-origin',
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.url) {
                throw new Error(data.message || 'Gagal mengunggah gambar. Pastikan format JPG/PNG/WebP maksimal 5 MB.');
            }

            insertImageHtml(data.url, file.name);
        } catch (err) {
            setUploadError(err.message || 'Gagal mengunggah gambar.');
        } finally {
            setUploading(false);
            if (fileInputRef.current) {
                fileInputRef.current.value = '';
            }
        }
    };

    const handlePaste = (e) => {
        const items = e.clipboardData?.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.startsWith('image/')) {
                e.preventDefault();
                const file = items[i].getAsFile();
                if (file) uploadFile(file);
                return;
            }
        }
    };

    return (
        <div className="rounded-xl border border-slate-200 overflow-hidden bg-white">
            {/* Toolbar */}
            <div className="flex flex-wrap items-center gap-1 p-2 bg-slate-50 border-b border-slate-200">
                <button
                    type="button"
                    onClick={() => exec('bold')}
                    disabled={showHtml}
                    className="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-extrabold text-slate-700 disabled:opacity-40"
                    title="Tebal (Bold)"
                >
                    B
                </button>
                <button
                    type="button"
                    onClick={() => exec('italic')}
                    disabled={showHtml}
                    className="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] italic font-bold text-slate-700 disabled:opacity-40"
                    title="Miring (Italic)"
                >
                    I
                </button>
                <button
                    type="button"
                    onClick={() => exec('underline')}
                    disabled={showHtml}
                    className="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] underline font-bold text-slate-700 disabled:opacity-40"
                    title="Garis Bawah"
                >
                    U
                </button>
                <button
                    type="button"
                    onClick={() => exec('formatBlock', '<h4>')}
                    disabled={showHtml}
                    className="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-bold text-slate-700 disabled:opacity-40"
                    title="Judul Bagian"
                >
                    Judul
                </button>
                <button
                    type="button"
                    onClick={() => exec('formatBlock', '<p>')}
                    disabled={showHtml}
                    className="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 disabled:opacity-40"
                    title="Paragraf Normal"
                >
                    Teks
                </button>

                <span className="w-px h-4 bg-slate-300 mx-0.5" />

                <button
                    type="button"
                    onClick={() => exec('insertUnorderedList')}
                    disabled={showHtml}
                    className="p-1.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 disabled:opacity-40"
                    title="Daftar Poin"
                >
                    <List className="w-3.5 h-3.5" />
                </button>
                <button
                    type="button"
                    onClick={() => exec('insertOrderedList')}
                    disabled={showHtml}
                    className="p-1.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 disabled:opacity-40"
                    title="Daftar Bernomor"
                >
                    <ListOrdered className="w-3.5 h-3.5" />
                </button>
                <button
                    type="button"
                    onClick={insertLink}
                    disabled={showHtml}
                    className="inline-flex items-center gap-1 px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 disabled:opacity-40"
                    title="Sisipkan Tautan"
                >
                    <Link2 className="w-3 h-3" /> Link
                </button>

                <span className="w-px h-4 bg-slate-300 mx-0.5" />

                <input
                    ref={fileInputRef}
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    className="hidden"
                    onChange={(e) => uploadFile(e.target.files?.[0])}
                />
                <button
                    type="button"
                    onClick={() => fileInputRef.current?.click()}
                    disabled={uploading}
                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-[#144D29] hover:bg-[#0D381E] text-white text-[11px] font-bold disabled:opacity-60"
                    title="Unggah gambar dari perangkat"
                >
                    <Upload className="w-3 h-3" /> {uploading ? 'Mengunggah...' : 'Upload Gambar'}
                </button>
                <button
                    type="button"
                    onClick={insertImageByUrl}
                    className="inline-flex items-center gap-1 px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700"
                    title="Sisipkan gambar dari URL"
                >
                    <ImagePlus className="w-3 h-3" /> URL Gambar
                </button>

                <button
                    type="button"
                    onClick={() => setShowHtml((v) => !v)}
                    className={`ml-auto inline-flex items-center gap-1 px-2 py-1 rounded border text-[11px] font-semibold ${
                        showHtml ? 'bg-[#0D381E] text-white border-[#0D381E]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                    }`}
                    title="Tampilkan / Edit Kode HTML"
                >
                    <Code2 className="w-3 h-3" /> HTML
                </button>
            </div>

            {uploadError && (
                <div className="px-3 py-2 bg-rose-50 border-b border-rose-200 text-[11px] font-semibold text-rose-700">
                    {uploadError}
                </div>
            )}

            {showHtml ? (
                <textarea
                    rows={7}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    placeholder={placeholder}
                    className="w-full p-3 text-xs font-mono text-slate-800 focus:outline-none"
                />
            ) : (
                <div
                    ref={editorRef}
                    contentEditable
                    suppressContentEditableWarning
                    onInput={syncChange}
                    onPaste={handlePaste}
                    data-placeholder={placeholder}
                    className="min-h-[170px] max-h-[420px] overflow-y-auto p-3.5 text-sm text-slate-800 leading-relaxed focus:outline-none [&_h4]:text-base [&_h4]:font-bold [&_h4]:text-[#0D381E] [&_h4]:mt-2 [&_h4]:mb-1 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_a]:text-[#144D29] [&_a]:underline [&_img]:max-w-full [&_img]:rounded-xl [&_img]:my-2 empty:before:content-[attr(data-placeholder)] empty:before:text-slate-400"
                />
            )}
            <div className="px-3 py-1.5 bg-slate-50/70 border-t border-slate-100 text-[10px] text-slate-500">
                Tips: Anda dapat langsung menempel (Ctrl+V) screenshot atau mengklik Upload Gambar (JPG/PNG/WebP, maks 5 MB).
            </div>
        </div>
    );
}
