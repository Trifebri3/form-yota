<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VolunteerDisasterResilienceFormSeeder extends Seeder
{
    public function run(): void
    {
        // Gunakan firstOrCreate agar core_user_id asli hasil login SSO trifebriansah321@gmail.com tidak tertimpa UUID acak
        $owner = FormUser::firstOrCreate(
            ['email' => 'trifebriansah321@gmail.com'],
            [
                'core_user_id' => (string) Str::uuid(),
                'yota_id' => 'YT-000001',
                'full_name' => 'Tri Febriansah',
                'role' => 'super_admin',
            ]
        );

        $existingForm = Form::where('slug', 'volunteer-yota-disaster-resilience')->first();
        $existingSettings = is_array($existingForm?->settings_json) ? $existingForm->settings_json : [];

        $form = Form::updateOrCreate(
            ['slug' => 'volunteer-yota-disaster-resilience'],
            [
                'code' => 'FRM-VOL-DR27',
                'title' => 'Formulir Pendaftaran Relawan — Yota Adiwidya Center',
                'description' => "Volunteer Recruitment | Januari 2027\n\nTerima kasih atas ketertarikan Anda untuk bergabung bersama Yota Adiwidya Center!\n\nFormulir ini digunakan untuk mengenal calon relawan, mengetahui ketersediaan waktu, serta mempersiapkan kebutuhan selama kegiatan berlangsung.\n\nMohon isi data dengan benar. Proses pengisian diperkirakan membutuhkan waktu sekitar 5–10 menit.\n\nButuh bantuan atau informasi lebih lanjut? Hubungi panitia melalui WhatsApp: 0853-2206-8702 (https://wa.me/6285322068702).",
                'category' => 'Recruitment',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa (Yota Adiwidya Center)',
                'project_scope' => 'Volunteer Recruitment | Januari 2027',
                'short_url' => 'https://p.siyota.or.id/volunteerdr',
                'status' => 'published',
                'settings_json' => array_merge($existingSettings, [
                    'banner_url' => $existingSettings['banner_url'] ?? '/banners/yota-disaster-resilience.jpg',
                    'show_sidebar_info' => true,
                    'send_email_copy' => true,
                    'limit_one_per_email' => true,
                    'contact_info' => 'WhatsApp 0853-2206-8702 (https://wa.me/6285322068702)',
                ]),
            ]
        );

        // Catatan: 1. Nama Lengkap & 2. Email Aktif otomatis tampil di kolom identitas utama di atas Segmen 1.
        $fields = [
            // A. DATA DIRI
            [
                'key' => 'sec_a_data_diri',
                'type' => 'section',
                'label' => 'A. DATA DIRI',
                'description' => 'Lengkapi informasi dasar berikut agar kami dapat mengenal Anda lebih dekat. (Nama Lengkap dan Email Aktif diisi pada kolom identitas utama di atas).',
                'required' => false,
            ],
            [
                'key' => 'tanggal_lahir',
                'type' => 'date',
                'label' => '3. Tanggal Lahir',
                'required' => true,
            ],
            [
                'key' => 'nomor_whatsapp',
                'type' => 'phone',
                'label' => '4. Nomor WhatsApp Aktif',
                'placeholder' => 'Contoh: 085322068702',
                'required' => true,
            ],
            [
                'key' => 'domisili',
                'type' => 'short_text',
                'label' => '5. Domisili Saat Ini',
                'description' => 'Tuliskan kecamatan dan kabupaten/kota.',
                'placeholder' => 'Contoh: Cisewu, Kabupaten Garut.',
                'required' => true,
            ],

            // B. KETERSEDIAAN
            [
                'key' => 'sec_b_ketersediaan',
                'type' => 'section',
                'label' => 'B. KETERSEDIAAN',
                'description' => 'Kegiatan relawan direncanakan berlangsung selama Januari 2027 di Baleendah, Kabupaten Bandung.',
                'required' => false,
            ],
            [
                'key' => 'ketersediaan_januari_2027',
                'type' => 'radio',
                'label' => '6. Bagaimana ketersediaan waktu Anda selama Januari 2027?',
                'options' => [
                    'Setiap hari',
                    'Hari kerja',
                    'Akhir pekan',
                    'Tanggal tertentu saja',
                ],
                'required' => true,
            ],
            [
                'key' => 'tanggal_tidak_bisa',
                'type' => 'short_text',
                'label' => '7. Apakah ada tanggal tertentu ketika Anda tidak dapat mengikuti kegiatan?',
                'description' => 'Jika ada, silakan tuliskan tanggalnya. Boleh dikosongkan jika tidak ada.',
                'placeholder' => 'Contoh: 12–14 Januari 2027 (opsional)',
                'required' => false,
            ],
            [
                'key' => 'kebutuhan_tempat_tinggal',
                'type' => 'radio',
                'label' => '8. Apakah Anda membutuhkan fasilitas tempat tinggal selama kegiatan?',
                'options' => [
                    'Ya, membutuhkan',
                    'Tidak membutuhkan',
                ],
                'required' => true,
            ],

            // C. MOTIVASI
            [
                'key' => 'sec_c_motivasi',
                'type' => 'section',
                'label' => 'C. MOTIVASI',
                'description' => 'Ceritakan sedikit tentang diri dan alasan Anda ingin bergabung.',
                'required' => false,
            ],
            [
                'key' => 'motivation_letter_singkat',
                'type' => 'long_text',
                'label' => '9. Mengapa Anda tertarik bergabung sebagai relawan Yota Adiwidya Center?',
                'description' => 'Ceritakan secara singkat motivasi, pengalaman atau kemampuan yang dimiliki, serta kontribusi yang ingin Anda berikan selama program. Tidak perlu panjang. Tuliskan dengan bahasa Anda sendiri (sekitar 100–200 kata).',
                'placeholder' => 'Tuliskan motivasi, pengalaman/kemampuan, serta kontribusi yang ingin Anda berikan...',
                'required' => true,
            ],

            // D. DOKUMEN PENDUKUNG
            [
                'key' => 'sec_d_dokumen',
                'type' => 'section',
                'label' => 'D. DOKUMEN PENDUKUNG',
                'description' => 'Unggah dokumen berikut untuk membantu proses seleksi dan administrasi relawan. Ketentuan: Format PDF/JPG/PNG, maksimal 5 MB per berkas.',
                'required' => false,
            ],
            [
                'key' => 'dokumen_cv',
                'type' => 'file',
                'label' => '10. CV atau Riwayat Singkat',
                'description' => 'Jika belum memiliki CV, Anda dapat mengunggah dokumen riwayat singkat.',
                'accept' => '.pdf,.jpg,.jpeg,.png',
                'required' => true,
            ],
            [
                'key' => 'foto_diri_terbaru',
                'type' => 'file',
                'label' => '11. Unggah Foto Diri Terbaru',
                'description' => 'Unggah foto diri terbaru Anda yang jelas dan memperlihatkan wajah (format JPG/PNG/WebP, maksimal 5 MB).',
                'accept' => 'image/*,.jpg,.jpeg,.png,.webp',
                'required' => true,
            ],
            [
                'key' => 'foto_scan_identitas',
                'type' => 'file',
                'label' => '12. Unggah Foto / Scan Identitas Diri (KTP, SIM, atau KTM)',
                'description' => 'Unggah foto atau hasil pindai KTP, SIM, atau KTM yang masih berlaku (format PDF/JPG/PNG, maksimal 5 MB).',
                'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
                'required' => true,
            ],

            // E. KESELAMATAN RELAWAN
            [
                'key' => 'sec_e_keselamatan',
                'type' => 'section',
                'label' => 'E. KESELAMATAN RELAWAN',
                'description' => 'Keselamatan setiap relawan merupakan prioritas kami. Informasi berikut digunakan untuk membantu panitia dalam mengantisipasi kondisi darurat selama kegiatan.',
                'required' => false,
            ],
            [
                'key' => 'kontak_darurat',
                'type' => 'short_text',
                'label' => '13. Kontak Darurat',
                'description' => 'Tuliskan nama, hubungan dengan Anda, dan nomor HP/WhatsApp yang dapat dihubungi.',
                'placeholder' => 'Contoh: Budi – Ayah – 08xxxxxxxxxx.',
                'required' => true,
            ],
            [
                'key' => 'info_keselamatan',
                'type' => 'long_text',
                'label' => '14. Apakah ada informasi khusus yang perlu diketahui panitia demi keselamatan Anda?',
                'description' => 'Opsional. Sampaikan informasi yang relevan untuk kesiapan kegiatan lapangan.',
                'placeholder' => 'Opsional (misal: alergi, kondisi medis khusus, atau kebutuhan lain)',
                'required' => false,
            ],
            [
                'key' => 'asuransi_kesehatan',
                'type' => 'radio',
                'label' => '15. Apakah Anda memiliki asuransi atau jaminan kesehatan?',
                'options' => [
                    'BPJS Kesehatan',
                    'Asuransi kesehatan lainnya',
                    'Tidak memiliki',
                    'Tidak ingin menyampaikan',
                ],
                'required' => false,
            ],

            // F. PERNYATAAN DAN PERSETUJUAN
            [
                'key' => 'sec_f_pernyataan',
                'type' => 'section',
                'label' => 'F. PERNYATAAN DAN PERSETUJUAN',
                'description' => 'Sebelum mengirimkan formulir, mohon baca dan setujui seluruh pernyataan berikut. Terima kasih telah meluangkan waktu untuk mendaftar. Kami menghargai setiap niat baik dan semangat Anda untuk berkontribusi. Sampai bertemu dalam proses selanjutnya bersama Yota Adiwidya Center!',
                'help_label' => 'Butuh bantuan? Hubungi Panitia via WhatsApp (0853-2206-8702)',
                'help_url' => 'https://wa.me/6285322068702',
                'required' => false,
            ],
            [
                'key' => 'pernyataan_1_kebenaran_data',
                'type' => 'agreement',
                'label' => 'Komitmen Relawan 1',
                'checkbox_text' => 'Saya menyatakan bahwa seluruh informasi yang diberikan dalam formulir ini benar dan dapat dipertanggungjawabkan.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_2_guidebook',
                'type' => 'agreement',
                'label' => 'Komitmen Relawan 2',
                'checkbox_text' => 'Saya telah membaca Volunteer Guidebook serta memahami hak, kewajiban, dan ketentuan sebagai relawan.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_3_seleksi_course_os',
                'type' => 'agreement',
                'label' => 'Komitmen Relawan 3',
                'checkbox_text' => 'Saya bersedia mengikuti proses seleksi, pembekalan, Short Course, dan menggunakan YOTA OS sesuai kebutuhan program.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_4_keselamatan',
                'type' => 'agreement',
                'label' => 'Komitmen Relawan 4',
                'checkbox_text' => 'Saya bersedia mematuhi arahan panitia, menjaga etika, serta mengikuti seluruh ketentuan keselamatan kegiatan.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_5_komitmen_ketersediaan',
                'type' => 'agreement',
                'label' => 'Komitmen Relawan 5',
                'checkbox_text' => 'Saya bersedia mengikuti rangkaian kegiatan sesuai komitmen dan ketersediaan yang telah saya sampaikan.',
                'required' => true,
            ],
            [
                'key' => 'persetujuan_penggunaan_data_pribadi',
                'type' => 'agreement',
                'label' => 'Persetujuan Penggunaan Data Pribadi',
                'description' => 'Saya menyetujui Yayasan Yota Wujudkan Asa untuk mengumpulkan, menyimpan, dan memproses data pribadi yang saya berikan dalam formulir ini sebatas keperluan rekrutmen, administrasi, komunikasi, dan keselamatan program, sesuai pemberitahuan privasi serta ketentuan Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.',
                'checkbox_text' => 'Saya telah membaca dan menyetujui pemberitahuan penggunaan data pribadi tersebut.',
                'required' => true,
            ],
        ];

        // Perbarui versi terbaru (atau buat versi 1 jika belum ada) agar langsung tampil di form publik
        $latestVersion = FormVersion::where('form_id', $form->id)->orderByDesc('version_number')->first();
        if ($latestVersion) {
            $latestVersion->update([
                'fields_json' => $fields,
                'is_published' => true,
                'published_at' => now(),
            ]);
        } else {
            FormVersion::create([
                'form_id' => $form->id,
                'version_number' => 1,
                'fields_json' => $fields,
                'is_published' => true,
                'published_at' => now(),
            ]);
        }

        $workflow = Workflow::firstOrCreate(
            ['form_id' => $form->id],
            [
                'name' => 'Seleksi Relawan Yota Adiwidya Center | Januari 2027',
                'code_prefix' => 'SIYOTA-VOL-2027',
                'is_multi_stage' => true,
            ]
        );

        if ($workflow->stages()->count() === 0) {
            $stages = [
                [1, 'STEP 01 — Pendaftaran & Kelengkapan Berkas', 'Pengisian data diri, ketersediaan Januari 2027, motivasi, dokumen pendukung, keselamatan relawan, dan pernyataan.', 'public'],
                [2, 'STEP 02 — Seleksi & Wawancara', 'Penilaian komitmen, kesesuaian jadwal, dan kesiapan relawan.', 'passed_only'],
                [3, 'STEP 03 — Pembekalan, Short Course & Aktivasi YOTA OS', 'Relawan terpilih menyelesaikan pembekalan, Short Course, dan onboarding YOTA OS.', 'passed_only'],
                [4, 'STEP 04 — Pelaksanaan Kegiatan Lapangan (Januari 2027)', 'Implementasi kegiatan relawan di Baleendah, Kabupaten Bandung.', 'passed_only'],
            ];

            foreach ($stages as [$num, $name, $desc, $vis]) {
                WorkflowStage::create([
                    'workflow_id' => $workflow->id,
                    'stage_number' => $num,
                    'name' => $name,
                    'description' => $desc,
                    'visibility' => $vis,
                    'fields_json' => [],
                    'approval_mode' => 'manual',
                    'requires_manual_approval' => true,
                ]);
            }
        }
    }
}
