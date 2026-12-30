<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_stages') && ! Schema::hasColumn('workflow_stages', 'is_active')) {
            Schema::table('workflow_stages', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('requires_manual_approval');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workflow_stages') && Schema::hasColumn('workflow_stages', 'is_active')) {
            Schema::table('workflow_stages', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
