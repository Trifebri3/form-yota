<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_stages')) {
            Schema::table('workflow_stages', function (Blueprint $table): void {
                if (! Schema::hasColumn('workflow_stages', 'content_html')) {
                    $table->longText('content_html')->nullable()->after('description');
                }
                if (! Schema::hasColumn('workflow_stages', 'visibility')) {
                    $table->string('visibility', 30)->default('passed_only')->after('content_html');
                }
                if (! Schema::hasColumn('workflow_stages', 'allowed_emails')) {
                    $table->json('allowed_emails')->nullable()->after('visibility');
                }
                if (! Schema::hasColumn('workflow_stages', 'resources_json')) {
                    $table->json('resources_json')->nullable()->after('allowed_emails');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workflow_stages')) {
            Schema::table('workflow_stages', function (Blueprint $table): void {
                foreach (['content_html', 'visibility', 'allowed_emails', 'resources_json'] as $col) {
                    if (Schema::hasColumn('workflow_stages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
