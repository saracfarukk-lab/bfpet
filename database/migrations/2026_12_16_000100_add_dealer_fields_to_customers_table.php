<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('company_name', 190)->nullable()->after('phone');
            $table->string('tax_office', 120)->nullable()->after('company_name');
            $table->string('tax_number', 20)->nullable()->after('tax_office');
            // Mevcut musteriler onayli sayilir; yeni bayi kayitlari "pending" acilir.
            $table->string('approval_status', 20)->default('approved')->after('is_active')->index();
            $table->timestamp('approved_at')->nullable()->after('approval_status');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        // Eski "B2B" etiket grubu bayi grubuna donusur.
        if (! DB::table('customer_groups')->where('slug', 'bayi')->exists()) {
            DB::table('customer_groups')->where('slug', 'b2b')->update([
                'name' => 'Bayi',
                'slug' => 'bayi',
                'description' => 'Onaylı bayi hesapları',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['company_name', 'tax_office', 'tax_number', 'approval_status', 'approved_at']);
        });
    }
};
