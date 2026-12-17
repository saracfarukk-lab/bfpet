<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Koşar Grup vantilatör altyapısının parçası olan Ortak Panel
 * (sipariş aktarımı) kaldırıldı. Daha önce kurulmuş lokal veritabanlarında
 * tablo kalmasın; "Durum merkezi" yetkisi yeni adıyla korunur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('common_panel_dispatches');

        if (! Schema::hasTable('permissions')) {
            return;
        }

        $old = DB::table('permissions')->where('name', 'common_panel.view')->first();
        $exists = DB::table('permissions')->where('name', 'integrations.view')->exists();

        if ($old !== null && ! $exists) {
            DB::table('permissions')->where('id', $old->id)->update([
                'name' => 'integrations.view',
                'label' => 'Entegrasyon durum merkezini görüntüleme',
            ]);
        }

        DB::table('permissions')->whereIn('name', ['common_panel.view', 'common_panel.manage'])->delete();
    }

    public function down(): void
    {
        // Geri alınmaz: Ortak Panel entegrasyonu koddan kaldırıldı.
    }
};
