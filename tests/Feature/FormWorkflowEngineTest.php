<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormUser;
use App\Models\Submission;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormWorkflowEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_full_multistage_submission_approval_continuation_and_csv_export(): void
    {
        $admin = FormUser::firstOrFail();
        $form = Form::where('slug', 'magang-siyota-2027')->firstOrFail();

        // 1. Public submission generates unified Submission ID (SIYOTA-MAGANG-2027-0001)
        $this->post('/f/magang-siyota-2027', [
            'submitter_name' => 'Alya Putri',
            'submitter_email' => 'alya@gmail.com',
            'answers' => [
                'jalur_pendaftaran' => 'Internship',
                'universitas' => 'ITB Informatika',
                'divisi_minat' => 'Digital Technology & Innovation',
                'motivasi' => 'Berkontribusi di SIYOTA',
                'persetujuan' => true,
            ],
        ])->assertRedirect();

        $sub = Submission::where('submitter_email', 'alya@gmail.com')->firstOrFail();
        $this->assertSame('SIYOTA-MAGANG-2027-0001', $sub->submission_code);

        // 2. Reviewer approves Stage 1 -> automatically unlocks Stage 2
        $this->actingAs($admin)->post("/submissions/{$sub->id}/review", [
            'decision' => 'approved',
            'score' => 92,
            'notes' => 'Berkas lengkap, lanjut seleksi administrasi.',
        ])->assertRedirect();

        $sub->refresh();
        $this->assertSame('stage_unlocked', $sub->status);
        $this->assertSame(2, $sub->currentStage->stage_number);

        // 3. Participant submits Stage 2 continuation without re-entering identity
        $this->post("/s/{$sub->submission_code}/{$sub->access_token}", [
            'answers' => ['catatan_tambahan' => 'Siap mengikuti tahap wawancara'],
        ])->assertRedirect();

        $this->assertDatabaseCount('submission_responses', 2);

        // 4. CSV export succeeds
        $this->actingAs($admin)->get("/studio/{$form->id}/export")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
