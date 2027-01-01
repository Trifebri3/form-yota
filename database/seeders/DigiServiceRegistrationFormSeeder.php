<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DigiServiceRegistrationFormSeeder extends Seeder
{
    public function run(): void
    {
        $owner = FormUser::firstOrCreate(
            ['email' => 'trifebriansah321@gmail.com'],
            [
                'core_user_id' => (string) Str::uuid(),
                'yota_id' => 'YT-000001',
                'full_name' => 'Tri Febriansah',
                'role' => 'super_admin',
            ]
        );

        $form = Form::updateOrCreate(
            ['slug' => 'registrasi-program-digiservice'],
            [
                'code' => 'FRM-DIGISERVICE',
                'title' => 'Formulir Registrasi Program DigiService — The Community Space by YOTA',
                'description' => 'Formulir resmi pendaftaran & asesmen awal transformasi digital (Website CMS, Digitalisasi UMKM, Destinasi Wisata, Portal Informasi Desa, dan Capacity Building) melalui 5 tahapan kolaborasi YOTA.',
                'category' => 'Community Space',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'The Community Space — DigiService',
                'short_url' => 'https://form.siyota.or.id/f/registrasi-program-digiservice',
                'status' => 'published',
                'settings_json' => [
                    'allow_draft' => true,
                    'confirmation_message' => 'Terima kasih! Pengajuan DigiService Anda telah masuk Langkah 01 (Registrasi & Asesmen). Simpan Kode Pengajuan untuk melacak progres di Langkah 02–05.',
                ],
            ]
        );

        $fields = [
            [
                'key' => 'nama_lembaga',
                'type' => 'short_text',
                'label' => 'Nama Komunitas / Lembaga / UMKM / Desa',
                'placeholder' => 'Contoh: Desa Wisata Cisewu / UMKM Kopi Pasirlangu',
                'required' => true,
            ],
            [
                'key' => 'nama_penanggung_jawab',
                'type' => 'short_text',
                'label' => 'Nama Lengkap Penanggung Jawab (PIC)',
                'placeholder' => 'Contoh: Budi Santoso',
                'required' => true,
            ],
            [
                'key' => 'nomor_whatsapp',
                'type' => 'short_text',
                'label' => 'Nomor WhatsApp Aktif PIC',
                'placeholder' => 'Contoh: 081234567890',
                'required' => true,
            ],
            [
                'key' => 'domisili_lembaga',
                'type' => 'short_text',
                'label' => 'Lokasi (Desa / Kecamatan / Kabupaten / Provinsi)',
                'placeholder' => 'Contoh: Kec. Cisewu, Kab. Garut, Jawa Barat',
                'required' => true,
            ],
            [
                'key' => 'kategori_komunitas',
                'type' => 'dropdown',
                'label' => 'Kategori Komunitas / Lembaga',
                'options' => [
                    'Desa Wisata — Mengangkat potensi alam & cerita lokal',
                    'Komunitas Budaya — Menjaga tradisi, seni & identitas lokal',
                    'Pelaku UMKM Lokal — Merintis ekosistem digital yang sehat',
                    'Sekolah & Pesantren — Transformasi pendidikan teknologi inklusif',
                    'Org. Kepemudaan — Ruang tumbuh ide & inovasi anak muda',
                    'Pemerintah Desa — Keterbukaan informasi pelayanan publik digital',
                ],
                'required' => true,
            ],
            [
                'key' => 'skema_program',
                'type' => 'dropdown',
                'label' => 'Pilihan Skema Program DigiService',
                'options' => [
                    'Program Community Service (Gratis, Tanpa Biaya — Subdomain & Hosting YOTA)',
                    'Program Mandiri / Custom (Domain Eksklusif .com/.id & Branding Penuh)',
                ],
                'required' => true,
            ],
            [
                'key' => 'fokus_layanan',
                'type' => 'checkbox',
                'label' => 'Layanan Transformasi Digital yang Dibutuhkan (Boleh pilih lebih dari 1)',
                'options' => [
                    'Digitalisasi UMKM (Branding Digital & Katalog Produk)',
                    'Destinasi Wisata (Storytelling Wisata & Reservasi Informasi)',
                    'Portal Informasi (News Portal CMS & Literasi Digital)',
                    'Capacity Building (Workshop Intensif & Konsultasi Strategi)',
                ],
                'required' => true,
            ],
            [
                'key' => 'cerita_kebutuhan',
                'type' => 'long_text',
                'label' => 'Ceritakan Profil Singkat, Tantangan Saat Ini & Tujuan Kolaborasi',
                'placeholder' => 'Jelaskan kondisi saat ini, target audiens, serta harapan setelah memiliki platform digital...',
                'required' => true,
            ],
            [
                'key' => 'tautan_sosmed',
                'type' => 'short_text',
                'label' => 'Link Media Sosial / Website Saat Ini (Jika Ada)',
                'placeholder' => 'Contoh: https://instagram.com/komunitasanda',
                'required' => false,
            ],
            [
                'key' => 'dokumen_asesmen_awal',
                'type' => 'file',
                'label' => 'Unggah Dokumen Asesmen Awal / Profil Lembaga (PDF / DOCX, maks. 5 MB)',
                'description' => 'Format bebas atau sesuai template Asesmen Awal 1 DigiService (PDF/DOCX, maks. 5 MB).',
                'accept' => '.pdf,.doc,.docx',
                'required' => true,
            ],
            [
                'key' => 'logo_atau_foto_kegiatan',
                'type' => 'file',
                'label' => 'Unggah Logo Lembaga atau Foto Kegiatan (JPG / PNG / PDF, maks. 5 MB)',
                'description' => 'Opsional: lampirkan logo resmi atau dokumentasi kegiatan sebagai bahan asesmen visual.',
                'accept' => '.jpg,.jpeg,.png,.pdf',
                'required' => false,
            ],
            [
                'key' => 'persetujuan_digiservice',
                'type' => 'agreement',
                'label' => 'Kami menyatakan data & dokumen asesmen awal yang dikirim benar dan siap mengikuti tahapan Verifikasi, Dialog Strategis, MoU, Development, hingga Pendampingan bersama YOTA.',
                'required' => true,
            ],
        ];

        FormVersion::updateOrCreate(
            ['form_id' => $form->id, 'version_number' => 1],
            [
                'fields_json' => $fields,
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        $workflow = Workflow::firstOrCreate(
            ['form_id' => $form->id],
            [
                'name' => 'Perjalanan Kolaborasi DigiService (5 Langkah)',
                'code_prefix' => 'SIYOTA-DIGI',
                'is_multi_stage' => true,
            ]
        );

        $stages = [
            [
                'num' => 1,
                'name' => 'Langkah 01 — Registrasi & Asesmen (Persiapan Dokumen)',
                'desc' => 'Daftarkan akun diri & lembaga Anda serta lengkapi Dokumen Asesmen Awal sebagai potret kebutuhan komunitas.',
                'fields' => [],
            ],
            [
                'num' => 2,
                'name' => 'Langkah 02 — Verifikasi & Dialog (Penyelarasan Visi)',
                'desc' => 'Tim YOTA meninjau dokumen Anda dan menjadwalkan Meeting Strategis untuk menyelaraskan visi serta memberikan feedback awal.',
                'fields' => [],
            ],
            [
                'num' => 3,
                'name' => 'Langkah 03 — Administrasi & MoU (Ikatan Resmi)',
                'desc' => 'Pengisian data konten detail serta penandatanganan Nota Kesepahaman (MoU) sebagai komitmen kolaborasi jangka panjang.',
                'fields' => [
                    [
                        'key' => 'dokumen_mou',
                        'type' => 'file',
                        'label' => 'Unggah Nota Kesepahaman (MoU) Bertandatangan (PDF, maks. 5 MB)',
                        'accept' => '.pdf',
                        'required' => true,
                    ],
                    [
                        'key' => 'materi_konten_detail',
                        'type' => 'file',
                        'label' => 'Unggah Paket Konten Website (Profil, Katalog/Layanan, Foto) (PDF / DOCX / ZIP, maks. 10 MB)',
                        'accept' => '.pdf,.doc,.docx,.zip',
                        'required' => true,
                    ],
                ],
            ],
            [
                'num' => 4,
                'name' => 'Langkah 04 — Tracing & Development (Proses Produksi)',
                'desc' => 'Pantau progres pembuatan sistem secara transparan: Review -> Pembuatan -> Finalisasi.',
                'fields' => [],
            ],
            [
                'num' => 5,
                'name' => 'Langkah 05 — Deploy & Pendampingan (Siap Mengangkasa)',
                'desc' => 'Setelah Demo & Feedback Program disetujui, website resmi Deploy disertai pendampingan penggunaan dan diskusi rutin.',
                'fields' => [],
            ],
        ];

        foreach ($stages as $st) {
            WorkflowStage::updateOrCreate(
                ['workflow_id' => $workflow->id, 'stage_number' => $st['num']],
                [
                    'name' => $st['name'],
                    'description' => $st['desc'],
                    'fields_json' => $st['fields'],
                    'approval_mode' => 'manual',
                    'requires_manual_approval' => true,
                    'is_active' => true,
                ]
            );
        }
    }
}
