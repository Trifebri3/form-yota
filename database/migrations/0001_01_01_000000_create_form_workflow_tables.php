<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id', 36)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('form_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('core_user_id')->unique();
            $table->string('yota_id', 30)->index();
            $table->string('full_name', 150);
            $table->string('email', 190)->unique();
            $table->string('role', 40)->default('form_manager');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('forms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('slug', 120)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('category', 50)->default('recruitment')->index();
            $table->uuid('owner_core_user_id')->nullable()->index();
            $table->string('organization_scope', 100)->nullable();
            $table->string('project_scope', 100)->nullable();
            $table->string('short_url', 255)->nullable();
            $table->string('status', 30)->default('published')->index();
            $table->timestamps();
        });

        Schema::create('form_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->json('fields_json');
            $table->json('logic_rules_json')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('workflows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('code_prefix', 50)->default('SIYOTA-FORM');
            $table->boolean('is_multi_stage')->default(true);
            $table->json('automation_rules_json')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_stages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workflow_id')->constrained('workflows')->cascadeOnDelete();
            $table->unsignedInteger('stage_number');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->json('fields_json')->nullable();
            $table->string('approval_mode', 30)->default('manual'); // manual | auto
            $table->boolean('requires_manual_approval')->default(true);
            $table->timestamp('deadline_at')->nullable();
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('submission_code', 60)->unique();
            $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
            $table->foreignUuid('form_version_id')->constrained('form_versions')->cascadeOnDelete();
            $table->foreignUuid('workflow_id')->nullable()->constrained('workflows')->nullOnDelete();
            $table->foreignUuid('current_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
            $table->string('submitter_name', 150);
            $table->string('submitter_email', 190)->index();
            $table->string('status', 40)->default('under_review')->index(); // under_review | stage_unlocked | approved | rejected | completed
            $table->string('access_token', 64)->unique();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('submission_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignUuid('stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
            $table->json('answers_json');
            $table->timestamp('submitted_at')->useCurrent();
        });

        Schema::create('submission_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignUuid('stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
            $table->string('reviewer_name', 150);
            $table->unsignedInteger('score')->nullable();
            $table->string('decision', 30); // approved | rejected | revision
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
        });

        Schema::create('form_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('category', 50)->index();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->json('fields_json');
            $table->json('stages_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_templates');
        Schema::dropIfExists('submission_reviews');
        Schema::dropIfExists('submission_responses');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('workflow_stages');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('form_versions');
        Schema::dropIfExists('forms');
        Schema::dropIfExists('form_users');
        Schema::dropIfExists('sessions');
    }
};
