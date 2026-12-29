<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('forms') && ! Schema::hasColumn('forms', 'settings_json')) {
            Schema::table('forms', function (Blueprint $table): void {
                $table->json('settings_json')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('forms') && Schema::hasColumn('forms', 'settings_json')) {
            Schema::table('forms', function (Blueprint $table): void {
                $table->dropColumn('settings_json');
            });
        }
    }
};
