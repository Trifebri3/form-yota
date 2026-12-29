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
            ['slug' => 'volunteer-yota-disaster-resilience'],
            [
                'code' => 'FRM-VOL-DR27',
                'title' => 'Form Pendaftaran Volunteer YOTA Disaster Resilience',
                'description' => "Januari 2027 | Baleendah, Kabupaten Bandung. Hanya tersedia 4 posisi relawan. Prioritas domisili Bandung dan sekitarnya. Data hanya digunakan untuk seleksi, administrasi, keselamatan, dan pelaksanaan program. Informasi: WhatsApp 085322068702.",
                'category' => 'Recruitment',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'YOTA Disaster Resilience 2027',
                'short_url' => 'https://p.siyota.or.id/volunteerdr',
                'status' => 'published',
                'settings_json' => [
                    'banner_url' => '/banners/yota-disaster-resilience.jpg',
                    'show_sidebar_info' => true,
                    'send_email_copy' => true,
                    'limit_one_per_email' => true,
                    'contact_info' => 'WhatsApp 085322068702',
                ],
            ]
        );

        // Catatan: Nama lengkap (1) & Email (4) sudah tersedia otomatis di bagian atas PublicForm.
        $fields = [
            // A. DATA DIRI
            [
                'key' => 'sec_a_data_diri',
                'type' => 'section',
                'label' => 'A. DATA DIRI',
                'description' => 'Lengkapi identitas dasar Anda. (Nama Lengkap & Email Aktif diisi pada kolom utama di atas).',
                'required' => false,
            ],
            [
                'key' => 'tanggal_lahir',
                'type' => 'date',
                'label' => '2. Tanggal lahir',
                'required' => true,
            ],
            [
                'key' => 'nomor_whatsapp',
                'type' => 'short_text',
                'label' => '3. Nomor WhatsApp aktif',
                'placeholder' => 'Contoh: 085322068702',
                'required' => true,
            ],
            [
                'key' => 'domisili',
                'type' => 'short_text',
                'label' => '5. Domisili saat ini (kecamatan dan kota/kabupaten)',
                'placeholder' => 'Contoh: Kec. Baleendah, Kabupaten Bandung',
                'required' => true,
            ],

            // B. KETERSEDIAAN
            [
                'key' => 'sec_b_ketersediaan',
                'type' => 'section',
                'label' => 'B. KETERSEDIAAN',
                'description' => 'Jadwal pelaksanaan program: Januari 2027 di Baleendah, Kabupaten Bandung.',
                'required' => false,
            ],
            [
                'key' => 'ketersediaan_januari_2027',
                'type' => 'radio',
                'label' => '6. Ketersediaan selama Januari 2027',
                'options' => [
                    'Setiap hari',
                    'Hari kerja saja',
                    'Akhir pekan saja',
                    'Hanya tanggal tertentu',
                ],
                'required' => true,
            ],
            [
                'key' => 'tanggal_tidak_bisa',
                'type' => 'short_text',
                'label' => '7. Tanggal yang tidak bisa diikuti (jika ada)',
                'placeholder' => 'Contoh: 12–14 Januari 2027 (kosongkan jika bisa semua tanggal)',
                'required' => false,
            ],
            [
                'key' => 'kebutuhan_tempat_tinggal',
                'type' => 'radio',
                'label' => '8. Apakah membutuhkan tempat tinggal selama kegiatan?',
                'options' => ['Ya', 'Tidak'],
                'required' => true,
            ],

            // C. MOTIVASI
            [
                'key' => 'sec_c_motivasi',
                'type' => 'section',
                'label' => 'C. MOTIVASI',
                'required' => false,
            ],
            [
                'key' => 'motivation_letter_singkat',
                'type' => 'long_text',
                'label' => '9. Motivation letter singkat: alasan bergabung, komitmen, dan kontribusi yang dapat diberikan',
                'placeholder' => 'Ceritakan alasan Anda bergabung, komitmen waktu, serta kontribusi nyata yang dapat diberikan...',
                'required' => true,
            ],

            // D. UNGGAH DOKUMEN
            [
                'key' => 'sec_d_dokumen',
                'type' => 'section',
                'label' => 'D. UNGGAH DOKUMEN',
                'description' => 'Unggah dokumen pendukung yang jelas dan mudah dibaca (maks. 5 MB per berkas).',
                'required' => false,
            ],
            [
                'key' => 'dokumen_cv',
                'type' => 'file',
                'label' => '10. CV atau riwayat singkat',
                'accept' => '.pdf,.doc,.docx',
                'required' => true,
            ],
            [
                'key' => 'foto_diri_terbaru',
                'type' => 'file',
                'label' => '11. Foto diri terbaru',
                'accept' => '.jpg,.jpeg,.png,.webp',
                'required' => true,
            ],
            [
                'key' => 'foto_scan_identitas',
                'type' => 'file',
                'label' => '12. Foto/scan identitas (KTP, SIM, atau KTM)',
                'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
                'required' => true,
            ],

            // E. KESELAMATAN
            [
                'key' => 'sec_e_keselamatan',
                'type' => 'section',
                'label' => 'E. KESELAMATAN',
                'description' => 'Informasi ini dijaga kerahasiaannya dan hanya digunakan untuk kepentingan keselamatan relawan di lapangan.',
                'required' => false,
            ],
            [
                'key' => 'kontak_darurat',
                'type' => 'short_text',
                'label' => '13. Kontak darurat (nama, hubungan, dan nomor HP)',
                'placeholder' => 'Contoh: Budi Santoso (Orang Tua) - 0812xxxxxxxx',
                'required' => true,
            ],
            [
                'key' => 'info_keselamatan',
                'type' => 'long_text',
                'label' => '14. Informasi yang perlu diketahui panitia demi keselamatanmu (opsional)',
                'placeholder' => 'Contoh: alergi makanan/obat, riwayat kondisi medis khusus, atau kebutuhan khusus lainnya',
                'required' => false,
            ],
            [
                'key' => 'asuransi_kesehatan',
                'type' => 'short_text',
                'label' => '15. Asuransi kesehatan yang dimiliki (opsional)',
                'placeholder' => 'Contoh: BPJS Kesehatan / Asuransi Swasta',
                'required' => false,
            ],

            // F. PERNYATAAN
            [
                'key' => 'sec_f_pernyataan',
                'type' => 'section',
                'label' => 'F. PERNYATAAN',
                'description' => 'Centang seluruh pernyataan di bawah ini sebagai bentuk persetujuan. Informasi lebih lanjut: WhatsApp 085322068702.',
                'help_label' => 'Hubungi Panitia via WhatsApp (085322068702)',
                'help_url' => 'https://wa.me/6285322068702',
                'required' => false,
            ],
            [
                'key' => 'pernyataan_1_kebenaran_data',
                'type' => 'agreement',
                'label' => 'Pernyataan 1',
                'checkbox_text' => 'Data yang saya berikan benar dan dapat dipertanggungjawabkan.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_2_guidebook',
                'type' => 'agreement',
                'label' => 'Pernyataan 2',
                'checkbox_text' => 'Saya telah membaca Volunteer Guidebook serta memahami hak dan kewajiban relawan.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_3_seleksi_course_os',
                'type' => 'agreement',
                'label' => 'Pernyataan 3',
                'checkbox_text' => 'Saya bersedia mengikuti seleksi dan pembekalan, menyelesaikan Short Course, dan menggunakan YOTA OS.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_4_keselamatan',
                'type' => 'agreement',
                'label' => 'Pernyataan 4',
                'checkbox_text' => 'Saya bersedia mematuhi arahan, etika, dan ketentuan keselamatan program.',
                'required' => true,
            ],
            [
                'key' => 'pernyataan_5_penggunaan_data',
                'type' => 'agreement',
                'label' => 'Pernyataan 5',
                'checkbox_text' => 'Saya menyetujui penggunaan data saya untuk keperluan program ini.',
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
                'name' => 'Seleksi Volunteer YOTA Disaster Resilience 2027',
                'code_prefix' => 'SIYOTA-VOL-DR27',
                'is_multi_stage' => true,
            ]
        );

        $stages = [
            [1, 'STEP 01 — Pendaftaran & Kelengkapan Berkas', 'Pengisian data diri, ketersediaan Januari 2027, motivasi, dokumen, keselamatan, dan pernyataan.'],
            [2, 'STEP 02 — Seleksi & Wawancara (Kuota 4 Relawan)', 'Penilaian komitmen, kesesuaian jadwal, dan prioritas domisili Bandung dan sekitarnya.'],
            [3, 'STEP 03 — Pembekalan, Short Course & Aktivasi YOTA OS', 'Relawan terpilih menyelesaikan Short Course di YOTA EDU dan onboarding YOTA OS.'],
            [4, 'STEP 04 — Pelaksanaan Lapangan Baleendah (Januari 2027)', 'Implementasi program YOTA Disaster Resilience bersama sekolah dan komunitas.'],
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
