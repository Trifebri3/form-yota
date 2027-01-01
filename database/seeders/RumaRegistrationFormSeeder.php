<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RumaRegistrationFormSeeder extends Seeder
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
            ['slug' => 'registrasi-kelompok-ruma'],
            [
                'code' => 'FRM-RUMA',
                'title' => 'Formulir Pendaftaran Kelompok Lokal RUMA — Ruang Usaha Masyarakat',
                'description' => 'Formulir pendampingan kelompok lokal (LMDH, Kelompok Tani, Koperasi, & Kelompok Usaha Desa) khusus sektor Hasil Hutan, Perkebunan/Kebun, dan Pertanian Regeneratif bersama The Community Space by YOTA.',
                'category' => 'RUMA',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'RUMA — Ruang Usaha Masyarakat',
                'short_url' => 'https://form.siyota.or.id/f/registrasi-kelompok-ruma',
                'status' => 'published',
                'settings_json' => [
                    'allow_draft' => true,
                    'confirmation_message' => 'Pendaftaran Kelompok RUMA berhasil diterima. Tim pendamping akan memverifikasi profil kelompok dan menghubungi Ketua/PIC.',
                ],
            ]
        );

        $fields = [
            [
                'key' => 'nama_kelompok',
                'type' => 'short_text',
                'label' => 'Nama Kelompok Lokal / LMDH / Kelompok Tani',
                'placeholder' => 'Contoh: LMDH Marga Mukti / Kelompok Tani Cisewu',
                'required' => true,
            ],
            [
                'key' => 'nama_ketua',
                'type' => 'short_text',
                'label' => 'Nama Ketua / Koordinator Kelompok',
                'placeholder' => 'Contoh: Bapak Asep Kurniawan',
                'required' => true,
            ],
            [
                'key' => 'nomor_whatsapp',
                'type' => 'short_text',
                'label' => 'Nomor WhatsApp Aktif Koordinator',
                'placeholder' => 'Contoh: 081234567890',
                'required' => true,
            ],
            [
                'key' => 'lokasi_kelompok',
                'type' => 'short_text',
                'label' => 'Lokasi Kelompok (Desa / Kecamatan / Kabupaten)',
                'placeholder' => 'Contoh: Desa Girimulya, Kec. Cisewu, Kab. Garut',
                'required' => true,
            ],
            [
                'key' => 'sektor_usaha',
                'type' => 'dropdown',
                'label' => 'Sektor Usaha Utama Kelompok',
                'options' => [
                    'Hasil Hutan Bukan Kayu (Madu Hutan, Bambu, Rotan, Kopi Agroforestri)',
                    'Perkebunan & Kebun Rakyat (Kopi, Kakao, Teh, Kapulaga, Rempah)',
                    'Pertanian Regeneratif & Pangan Lokal (Sayuran, Pupuk Organik, Bibit)',
                    'Gabungan Hutan, Kebun & Pertanian',
                ],
                'required' => true,
            ],
            [
                'key' => 'jumlah_anggota',
                'type' => 'short_text',
                'label' => 'Jumlah Anggota Aktif dalam Kelompok',
                'placeholder' => 'Contoh: 25 orang',
                'required' => true,
            ],
            [
                'key' => 'komoditas_unggulan',
                'type' => 'long_text',
                'label' => 'Komoditas Unggulan, Luas Lahan Kelola & Estimasi Kapasitas Panen',
                'placeholder' => 'Jelaskan komoditas utama yang dihasilkan kelompok dan kendala pasca-panen/pemasaran saat ini...',
                'required' => true,
            ],
            [
                'key' => 'kebutuhan_pendampingan',
                'type' => 'checkbox',
                'label' => 'Fokus Pendampingan RUMA yang Diharapkan',
                'options' => [
                    'Pengolahan & Peningkatan Mutu Pasca-Panen',
                    'Pengemasan (Packaging) & Identitas Produk',
                    'Integrasi Etalase UMKM Digital (DigiService)',
                    'Pemetaan Lahan & Titik Pohon Produktif (BioTag)',
                ],
                'required' => true,
            ],
            [
                'key' => 'dokumen_profil_kelompok',
                'type' => 'file',
                'label' => 'Unggah Profil Kelompok / Surat Keterangan Kelompok (PDF / DOCX / JPG, maks. 5 MB)',
                'description' => 'Lampirkan daftar anggota atau SK kelompok tani/LMDH jika tersedia.',
                'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png',
                'required' => false,
            ],
            [
                'key' => 'foto_lahan_atau_produk',
                'type' => 'file',
                'label' => 'Unggah Foto Lahan / Kebun / Hasil Panen Kelompok (JPG / PNG / PDF, maks. 5 MB)',
                'accept' => '.jpg,.jpeg,.png,.pdf',
                'required' => true,
            ],
            [
                'key' => 'persetujuan_ruma',
                'type' => 'agreement',
                'label' => 'Kelompok kami bersedia mengikuti pendampingan, pencatatan mutu, dan kolaborasi lestari bersama RUMA (Ruang Usaha Masyarakat) YOTA.',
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
                'name' => 'Alur Pendampingan Kelompok RUMA',
                'code_prefix' => 'SIYOTA-RUMA',
                'is_multi_stage' => true,
            ]
        );

        $stages = [
            [1, 'Tahap 01 — Registrasi & Profil Kelompok', 'Kelompok lokal mendaftarkan profil usaha hasil hutan, kebun, atau pertanian.'],
            [2, 'Tahap 02 — Verifikasi Lapangan & Dialog Kebutuhan', 'Tim RUMA meninjau komoditas, kapasitas panen, dan kebutuhan pendampingan.'],
            [3, 'Tahap 03 — Kesepakatan Pendampingan & Rencana Usaha', 'Penyusunan rencana kerja pendampingan pasca-panen, BioTag, dan etalase DigiService.'],
            [4, 'Tahap 04 — Pendampingan Aktif & Akses Pasar', 'Pelaksanaan pendampingan kelompok dan publikasi produk melalui ekosistem YOTA.'],
        ];

        foreach ($stages as [$num, $name, $desc]) {
            WorkflowStage::updateOrCreate(
                ['workflow_id' => $workflow->id, 'stage_number' => $num],
                [
                    'name' => $name,
                    'description' => $desc,
                    'fields_json' => [],
                    'approval_mode' => 'manual',
                    'requires_manual_approval' => true,
                    'is_active' => true,
                ]
            );
        }
    }
}
