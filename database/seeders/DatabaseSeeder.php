<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = FormUser::updateOrCreate(
            ['email' => 'trifebriansah321@gmail.com'],
            [
                'core_user_id' => (string) Str::uuid(),
                'yota_id' => 'YT-000001',
                'full_name' => 'Tri Febriansyah',
                'role' => 'super_admin',
            ]
        );

        // 10 Kategori Template Library sesuai SRS
        $templates = [
            ['Recruitment', 'Pendaftaran Magang & Volunteer SIYOTA', 'Multi-step recruitment dengan seleksi berkas, wawancara, dan onboarding.'],
            ['Registration', 'Registrasi Event & Workshop', 'Pendaftaran kegiatan lengkap dengan pilihan sesi & konfirmasi kehadiran.'],
            ['Organization', 'Pengajuan Keanggotaan & Kemitraan', 'Formulir resmi calon anggota baru atau mitra lembaga YOTA.'],
            ['Project', 'Pengajuan Proposal Proyek Sosial', 'Pengumpulan proposal proyek, tujuan, penerima manfaat, dan estimasi jadwal.'],
            ['Evaluation', 'Evaluasi Kinerja Tim & Program', 'Penilaian berkala fasilitator, relawan, dan pelaksana proyek.'],
            ['Survey', 'Survei Kepuasan & Umpan Balik', 'Survei kepuasan peserta kegiatan dan rekomendasi perbaikan.'],
            ['Research', 'Kuesioner & Pengumpulan Data Lapangan', 'Pengumpulan data survei masyarakat dengan dukungan lokasi GPS.'],
            ['Administration', 'Permohonan Surat & Reimbursement', 'Pengajuan surat resmi (terhubung ADM) dan klaim pengeluaran operasional.'],
            ['Monitoring', 'Laporan Aktivitas & Monitoring Lapangan', 'Pelaporan kegiatan lapangan mingguan beserta unggah dokumentasi.'],
            ['Assessment', 'Pre-Test & Post-Test Pembelajaran', 'Evaluasi pemahaman peserta sebelum dan sesudah pelatihan YOTA EDU.'],
        ];

        foreach ($templates as [$cat, $name, $desc]) {
            FormTemplate::firstOrCreate(
                ['category' => $cat, 'name' => $name],
                [
                    'description' => $desc,
                    'fields_json' => [
                        ['key' => 'jalur_pendaftaran', 'type' => 'dropdown', 'label' => 'Jalur / Kategori', 'required' => true, 'options' => ['Volunteer', 'Internship', 'Partner', 'Other']],
                        ['key' => 'pengalaman_organisasi', 'type' => 'long_text', 'label' => 'Pengalaman Organisasi', 'required' => false, 'show_if' => ['field' => 'jalur_pendaftaran', 'equals' => 'Volunteer']],
                        ['key' => 'informasi_pendidikan', 'type' => 'short_text', 'label' => 'Universitas / Jurusan / Semester', 'required' => false, 'show_if' => ['field' => 'jalur_pendaftaran', 'equals' => 'Internship']],
                        ['key' => 'profil_lembaga', 'type' => 'short_text', 'label' => 'Nama Instansi / Lembaga Mitra', 'required' => false, 'show_if' => ['field' => 'jalur_pendaftaran', 'equals' => 'Partner']],
                        ['key' => 'motivasi', 'type' => 'long_text', 'label' => 'Motivasi & Kontribusi yang Diharapkan', 'required' => true],
                        ['key' => 'persetujuan_data', 'type' => 'agreement', 'label' => 'Saya menyetujui pengolahan data sesuai kebijakan privasi SIYOTA', 'required' => true],
                    ],
                ]
            );
        }

        // Seed 1 Multi-Stage Flagship Form: MAGANG SIYOTA 2027 (5 Stages)
        $magang = Form::firstOrCreate(
            ['slug' => 'magang-siyota-2027'],
            [
                'code' => 'FRM-MAGANG27',
                'title' => 'MAGANG SIYOTA 2027',
                'description' => 'Program magang & pengembangan talenta eksekutif SIYOTA berbasis multi-step workflow dengan satu Submission ID terpadu.',
                'category' => 'Recruitment',
                'owner_core_user_id' => $user->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'SIYOTA Talent 2027',
                'short_url' => 'https://p.siyota.or.id/magang',
                'status' => 'published',
            ]
        );

        if ($magang->versions()->count() === 0) {
            FormVersion::create([
                'form_id' => $magang->id,
                'version_number' => 1,
                'fields_json' => [
                    ['key' => 'jalur_pendaftaran', 'type' => 'dropdown', 'label' => 'Pilih Jalur Pendaftaran', 'required' => true, 'options' => ['Internship', 'Volunteer', 'Partner']],
                    ['key' => 'universitas', 'type' => 'short_text', 'label' => 'Asal Universitas & Program Studi', 'required' => false, 'show_if' => ['field' => 'jalur_pendaftaran', 'equals' => 'Internship']],
                    ['key' => 'pengalaman_organisasi', 'type' => 'long_text', 'label' => 'Pengalaman Organisasi & Relawan', 'required' => false, 'show_if' => ['field' => 'jalur_pendaftaran', 'equals' => 'Volunteer']],
                    ['key' => 'divisi_minat', 'type' => 'dropdown', 'label' => 'Divisi yang Diminati', 'required' => true, 'options' => ['Digital Technology & Innovation', 'Education & Learning', 'Project Management', 'Community Engagement']],
                    ['key' => 'motivasi', 'type' => 'long_text', 'label' => 'Motivasi Bergabung di SIYOTA', 'required' => true],
                    ['key' => 'persetujuan', 'type' => 'agreement', 'label' => 'Saya menyatakan data yang diisi benar & menyetujui kebijakan SIYOTA', 'required' => true],
                ],
                'is_published' => true,
                'published_at' => now(),
            ]);

            $workflow = Workflow::create([
                'form_id' => $magang->id,
                'name' => 'Alur Seleksi MAGANG SIYOTA 2027',
                'code_prefix' => 'SIYOTA-MAGANG-2027',
                'is_multi_stage' => true,
            ]);

            $stages = [
                [1, 'STEP 01 — Registration', 'Form pendaftaran awal, identitas, pendidikan, motivasi, dan dokumen.', []],
                [2, 'STEP 02 — Administrative Selection', 'Admin memverifikasi kelengkapan dan persyaratan peserta.', []],
                [3, 'STEP 03 — Interview', 'Peserta yang lolos menerima akses formulir jadwal & studi kasus wawancara.', [['key' => 'jadwal_wawancara', 'type' => 'dropdown', 'label' => 'Pilih Slot Wawancara', 'required' => true, 'options' => ['Senin 10:00 WIB', 'Selasa 14:00 WIB', 'Rabu 19:30 WIB']], ['key' => 'tautan_portofolio', 'type' => 'short_text', 'label' => 'Tautan Portofolio / GitHub / LinkedIn', 'required' => true]]],
                [4, 'STEP 04 — Final Selection', 'Pengumuman hasil seleksi akhir dan konfirmasi kesediaan.', [['key' => 'konfirmasi_kesediaan', 'type' => 'dropdown', 'label' => 'Konfirmasi Kesediaan Mengikuti Magang', 'required' => true, 'options' => ['Ya, Saya Bersedia', 'Mengundurkan Diri']]]],
                [5, 'STEP 05 — Onboarding', 'Pengisian data lanjutan, komitmen, dan siap masuk SIYOTA Access & Hub.', [['key' => 'komitmen_onboarding', 'type' => 'agreement', 'label' => 'Saya berkomitmen mengikuti seluruh rangkaian onboarding SIYOTA', 'required' => true]]],
            ];

            foreach ($stages as [$num, $name, $desc, $fields]) {
                WorkflowStage::create([
                    'workflow_id' => $workflow->id,
                    'stage_number' => $num,
                    'name' => $name,
                    'description' => $desc,
                    'fields_json' => $fields,
                    'approval_mode' => 'manual',
                    'requires_manual_approval' => true,
                ]);
            }
        }

        $this->call(InternshipAdministrationFormSeeder::class);
        $this->call(VolunteerDisasterResilienceFormSeeder::class);
        $this->call(DigiServiceRegistrationFormSeeder::class);
        $this->call(RumaRegistrationFormSeeder::class);
        $this->call(BioTagRegistrationFormSeeder::class);
    }
}
