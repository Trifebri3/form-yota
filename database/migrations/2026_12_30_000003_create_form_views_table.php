<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('form_views')) {
            Schema::create('form_views', function (Blueprint $table): void {
                $table->id();
                $table->foreignUuid('form_id')->constrained('forms')->cascadeOnDelete();
                $table->string('visitor_hash', 64)->index();
                $table->string('device_type', 20)->default('desktop');
                $table->string('referrer_host', 120)->nullable();
                $table->string('utm_source', 80)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('viewed_at')->useCurrent()->index();

                $table->index(['form_id', 'viewed_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_views');
    }
};
