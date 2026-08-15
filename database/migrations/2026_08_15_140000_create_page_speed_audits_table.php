<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_speed_audits', function (Blueprint $table): void {
            $table->id();
            $table->string('page_key', 64);
            $table->string('label', 120);
            $table->string('url', 500);
            $table->string('strategy', 16);
            $table->unsignedTinyInteger('performance_score')->nullable();
            $table->unsignedInteger('fcp_ms')->nullable();
            $table->unsignedInteger('lcp_ms')->nullable();
            $table->decimal('cls', 8, 3)->nullable();
            $table->unsignedInteger('tbt_ms')->nullable();
            $table->unsignedInteger('speed_index_ms')->nullable();
            $table->json('opportunities')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamp('measured_at')->nullable();
            $table->timestamps();

            $table->index(['page_key', 'strategy', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_speed_audits');
    }
};
