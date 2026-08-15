<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('payment_reminder_sent_at')->nullable()->after('paid_at');
        });

        Schema::create('project_references', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('client', 190)->nullable();
            $table->string('location', 190)->nullable();
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_url', 500)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('search_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('term', 190);
            $table->unsignedInteger('results_count')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index('term');
            $table->index('created_at');
        });

        Schema::create('visitor_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('visitor_key', 64)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('landing_path', 500)->nullable();
            $table->string('last_path', 500)->nullable();
            $table->unsignedInteger('page_views')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('theme_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_settings');
        Schema::dropIfExists('visitor_sessions');
        Schema::dropIfExists('search_logs');
        Schema::dropIfExists('project_references');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('payment_reminder_sent_at');
        });
    }
};
