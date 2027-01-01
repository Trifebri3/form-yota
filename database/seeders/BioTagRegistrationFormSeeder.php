<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\FormVersion;
use App\Models\Workflow;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BioTagRegistrationFormSeeder extends Seeder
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
            ['slug' => 'registrasi-kolaborasi-biotag'],
            [
                'code' => 'FRM-BIOTAG',
                'title' => 'Formulir Kolaborasi Penanaman & Pemetaan Titik Pohon — BioTag by YOTA',
                'description' => 'Formulir resmi bagi kelompok masyarakat, LMDH, basecamp, dan komunitas relawan untuk kolaborasi penanaman pohon, geo-tagging GPS, penandaan QR BioTag, serta pemantauan kawasan sumber mata air.',
                'category' => 'BioTag',
                'owner_core_user_id' => $owner->core_user_id,
                'organization_scope' => 'Yayasan Yota Wujudkan Asa',
                'project_scope' => 'BioTag by YOTA',
                'short_url' => 'https://form.siyota.or.id/f/registrasi-kolaborasi-biotag',
                'status' => 'published',
                'settings_json' => [
                    'allow_draft' => true,
                    'confirmation_message' => 'Usulan kolaborasi BioTag berhasil dikirim. Tim konservasi & GIS YOTA akan memvalidasi lokasi serta menyiapkan kode QR BioTag untuk kelompok Anda.',
                ],
            ]
        );

        $fields = [
            [
                'key' => 'nama_kelompok',
                'type' => 'short_text',
                'label' => 'Nama Kelompok / Komunitas / LMDH / Lembaga Pengelola',
                'placeholder' => 'Contoh: LMDH Marga Mukti / Basecamp Artapela',
                'required' => true,
            ],
            [
                'key' => 'nama_koordinator',
                'type' => 'short_text',
                'label' => 'Nama Koordinator Lapangan',
                'placeholder' => 'Contoh: Raka Pratama',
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
                'key' => 'lokasi_kawasan',
                'type' => 'short_text',
                'label' => 'Lokasi Kawasan Penanaman / Pemetaan (Desa, Kecamatan, Gunung/Mata Air)',
                'placeholder' => 'Contoh: Zona Mata Air Cisewu, Kab. Garut',
                'required' => true,
            ],
            [
                'key' => 'jenis_kolaborasi_biotag',
                'type' => 'checkbox',
                'label' => 'Jenis Kolaborasi BioTag yang Diajukan',
                'options' => [
                    'Penanaman Pohon Baru & Geo-Tagging Titik Tanam',
                    'Pemetaan Titik Pohon Eksisting / Agroforestri',
                    'Konservasi & Perlindungan Zona Sumber Mata Air',
                    'Monitoring Pertumbuhan Berkala Berbasis QR Tag',
                ],
                'required' => true,
            ],
            [
                'key' => 'estimasi_jumlah_pohon',
                'type' => 'short_text',
                'label' => 'Estimasi Jumlah Pohon / Bibit yang Ditanam atau Dipetakan',
                'placeholder' => 'Contoh: 150 batang / bibit',
                'required' => true,
            ],
            [
                'key' => 'jenis_spesies',
                'type' => 'long_text',
                'label' => 'Jenis Tanaman / Spesies Utama & Status Lahan',
                'placeholder' => 'Contoh: Kopi Arabika, Bambu Konservasi, Rasamala, Alpukat — Lahan Perhutani / Tanah Desa...',
                'required' => true,
            ],
            [
                'key' => 'koordinat_awal',
                'type' => 'short_text',
                'label' => 'Titik Koordinat Awal Kawasan (Opsional)',
                'placeholder' => 'Contoh: -7.38124, 107.49812',
                'required' => false,
            ],
            [
                'key' => 'dokumen_usulan_atau_peta',
                'type' => 'file',
                'label' => 'Unggah Proposal / Surat Dukungan Pengelola Kawasan / Sketsa Peta (PDF / DOCX / JPG, maks. 5 MB)',
                'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png',
                'required' => false,
            ],
            [
                'key' => 'foto_lokasi_kawasan',
                'type' => 'file',
                'label' => 'Unggah Foto Kondisi Kawasan Penanaman / Mata Air (JPG / PNG, maks. 5 MB)',
                'accept' => '.jpg,.jpeg,.png',
                'required' => true,
            ],
            [
                'key' => 'persetujuan_biotag',
                'type' => 'agreement',
                'label' => 'Kelompok kami berkomitmen menjaga transparansi titik koordinat pohon dan melakukan pelaporan pemantauan pertumbuhan secara berkala bersama BioTag by YOTA.',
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
                'name' => 'Alur Kolaborasi Tanam & Pemetaan BioTag',
                'code_prefix' => 'SIYOTA-BIOTAG',
                'is_multi_stage' => true,
            ]
        );

        $stages = [
            [1, 'Tahap 01 — Pendaftaran Kelompok & Usulan Lokasi', 'Kelompok mengajukan titik kawasan konservasi, estimasi bibit, dan foto lokasi.'],
            [2, 'Tahap 02 — Validasi Kawasan & Jenis Bibit', 'Tim konservasi YOTA memvalidasi kesesuaian ekologi dan kesiapan pengelola lahan.'],
            [3, 'Tahap 03 — Eksekusi Penanaman & Geo-Tagging QR', 'Penanaman bersama, pencatatan koordinat GPS, serta pemasangan kode QR BioTag.'],
            [4, 'Tahap 04 — Monitoring Berkala & Transparansi Dampak', 'Pembaruan foto/kondisi pertumbuhan pohon dan sinkronisasi ke dashboard Transparansi Dampak.'],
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
