<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('external_id', 120)->nullable()->after('carrier');
            $table->string('label_path', 500)->nullable()->after('tracking_url');
            $table->json('meta')->nullable()->after('delivered_at');
            $table->timestamp('last_synced_at')->nullable()->after('meta');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn(['external_id', 'label_path', 'meta', 'last_synced_at']);
        });
    }
};
