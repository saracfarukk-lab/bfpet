<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_baselines', function (Blueprint $table): void {
            $table->unsignedSmallInteger('final_http_status')->nullable()->after('http_status');
            $table->unsignedSmallInteger('redirect_count')->default(0)->after('final_url');
            $table->string('redirect_error', 100)->nullable()->after('redirect_count');
        });
    }

    public function down(): void
    {
        Schema::table('seo_baselines', function (Blueprint $table): void {
            $table->dropColumn(['final_http_status', 'redirect_count', 'redirect_error']);
        });
    }
};
