<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InternshipAdministrationFormSeeder extends Seeder
{
    public function run(): void
    {
        $owner = FormUser::updateOrCreate(
            ['email' => 'trifebriansah321@gmail.com'],
            [
                'core_user_id' => (string) Str::uuid(),
                'yota_id' => 'YT-000001',
                'full_name' => 'Tri Febriansah',
                'role' => 'super_admin',
            ]
        );

        $form = Form::updateOrCreate(
            ['slug' => 'pengumpulan-administrasi-internship'],
            [
                'code' => 'FRM-INTERN-ADM',
                'title' => 'Formulir Pengumpulan Administrasi Internship SIYOTA',
                'description' => 'Formulir resmi pengumpulan berkas administrasi program Internship Yayasan Yota Wujudkan Asa (Yota Adiwidya Center), meliputi Surat Permohonan Magang (template: https://p.siyota.or.id/templatepermohonanmagang), CV, Link Portofolio, Motivation Letter, dan Identitas Dasar peserta.',
                'category' => 'Recruitment',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'SIYOTA Internship Program',
                'short_url' => 'https://p.siyota.or.id/administrasiinternship',
                'status' => 'published',
            ]
        );

        $fields = [
            // === IDENTITAS DASAR ===
            [
                'key' => 'nomor_whatsapp',
                'type' => 'short_text',
                'label' => 'Nomor WhatsApp Aktif',
                'placeholder' => 'Contoh: 081234567890',
                'required' => true,
            ],
            [
                'key' => 'jenis_kelamin',
                'type' => 'dropdown',
                'label' => 'Jenis Kelamin',
                'options' => ['Laki-laki', 'Perempuan'],
                'required' => true,
            ],
            [
                'key' => 'domisili',
                'type' => 'short_text',
                'label' => 'Domisili Saat Ini (Kota / Kabupaten)',
                'placeholder' => 'Contoh: Kota Bandung, Jawa Barat',
                'required' => true,
            ],
            [
                'key' => 'asal_instansi',
                'type' => 'short_text',
                'label' => 'Asal Perguruan Tinggi / Sekolah',
                'placeholder' => 'Contoh: UIN Sunan Gunung Djati Bandung',
                'required' => true,
            ],
            [
                'key' => 'jurusan_prodi',
                'type' => 'short_text',
                'label' => 'Fakultas / Program Studi / Jurusan',
                'placeholder' => 'Contoh: Teknik Informatika / Manajemen / Pendidikan',
                'required' => true,
            ],
            [
                'key' => 'semester_tingkat',
                'type' => 'short_text',
                'label' => 'Semester / Tingkat Saat Ini',
                'placeholder' => 'Contoh: Semester 6 / Fresh Graduate',
                'required' => true,
            ],
            [
                'key' => 'divisi_internship',
                'type' => 'dropdown',
                'label' => 'Divisi / Bidang Internship yang Dituju',
                'options' => [
                    'Project & Program Management',
                    'Digital Technology & Innovation (IT / IoT)',
                    'Education & Learning (YOTA EDU)',
                    'Communication, Media & Creative (OMC)',
                    'Community Engagement & Conservation',
                    'Research, Publication & Advocacy',
                    'Administration & Operations',
                ],
                'required' => true,
            ],
            [
                'key' => 'periode_magang',
                'type' => 'short_text',
                'label' => 'Rencana Periode / Durasi Magang',
                'placeholder' => 'Contoh: Juli – September 2026 (3 Bulan)',
                'required' => true,
            ],

            // === 4 BERKAS ADMINISTRASI INTERNSHIP ===
            [
                'key' => 'surat_permohonan_magang',
                'type' => 'file',
                'label' => '1. Surat Permohonan Magang (Ditujukan ke Yayasan Yota Wujudkan Asa)',
                'description' => 'Unggah Surat Permohonan Magang yang ditujukan kepada Yayasan Yota Wujudkan Asa (Yota Adiwidya Center). Gunakan format template resmi pada tautan di bawah ini (PDF/DOCX, maks. 5 MB).',
                'help_label' => 'Unduh Template Surat Permohonan Magang (p.siyota.or.id/templatepermohonanmagang)',
                'help_url' => 'https://p.siyota.or.id/templatepermohonanmagang',
                'accept' => '.pdf,.doc,.docx',
                'required' => true,
            ],
            [
                'key' => 'pengumpulan_cv',
                'type' => 'file',
                'label' => '2. Pengumpulan CV (Curriculum Vitae)',
                'description' => 'Unggah Curriculum Vitae terbaru Anda yang memuat riwayat pendidikan, pengalaman organisasi/proyek, serta keahlian (PDF/DOCX, maks. 5 MB).',
                'accept' => '.pdf,.doc,.docx',
                'required' => true,
            ],
            [
                'key' => 'link_portofolio',
                'type' => 'short_text',
                'label' => '3. Link Portofolio',
                'description' => 'Cantumkan tautan portofolio karya/proyek Anda (Google Drive, Behance, GitHub, LinkedIn, Notion, atau website pribadi). Pastikan akses link dibuka agar dapat ditinjau tim.',
                'placeholder' => 'https://drive.google.com/... atau https://github.com/...',
                'required' => false,
            ],
            [
                'key' => 'dokumen_motivation_letter',
                'type' => 'file',
                'label' => '4. Dokumen Motivation Letter',
                'description' => 'Unggah dokumen Motivation Letter yang menjelaskan latar belakang, motivasi bergabung, serta kontribusi yang ingin Anda berikan selama program internship di SIYOTA (PDF/DOCX, maks. 5 MB).',
                'accept' => '.pdf,.doc,.docx',
                'required' => true,
            ],

            // === PERSETUJUAN ===
            [
                'key' => 'persetujuan_administrasi',
                'type' => 'agreement',
                'label' => 'Saya menyatakan bahwa seluruh identitas dasar dan berkas administrasi internship yang dikirimkan adalah benar serta sesuai ketentuan Yayasan Yota Wujudkan Asa.',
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
                'name' => 'Alur Verifikasi Administrasi Internship SIYOTA',
                'code_prefix' => 'SIYOTA-INTERN-ADM',
                'is_multi_stage' => true,
            ]
        );

        $stages = [
            [1, 'STEP 01 — Pengumpulan Berkas Administrasi', 'Peserta mengisi identitas dasar serta mengunggah Surat Permohonan Magang, CV, Link Portofolio, dan Motivation Letter.'],
            [2, 'STEP 02 — Verifikasi Kelengkapan Dokumen', 'Tim admin & HR SIYOTA memeriksa keabsahan Surat Permohonan Magang, CV, Portofolio, dan Motivation Letter.'],
            [3, 'STEP 03 — Konfirmasi & Penerimaan Internship', 'Penerbitan surat penerimaan magang (terhubung ADM) serta aktivasi akses peserta ke SIYOTA Workspace.'],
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
                ]
            );
        }
    }
}
