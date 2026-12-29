<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('form_drafts')) {
            Schema::create('form_drafts', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
                $table->string('draft_token', 64)->unique();
                $table->string('submitter_name', 150)->nullable();
                $table->string('submitter_email', 190)->nullable();
                $table->json('answers_json')->nullable();
                $table->unsignedInteger('current_segment')->default(0);
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->boolean('is_silent')->default(true); // true = autodraft diam-diam, false = user klik Simpan Draft
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('last_saved_at')->nullable();
                $table->timestamps();

                $table->index(['form_id', 'last_saved_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_drafts');
    }
};
