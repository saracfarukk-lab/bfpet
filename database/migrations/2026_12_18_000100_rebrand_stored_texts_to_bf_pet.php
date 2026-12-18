<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daha önce veritabanına yazılmış e-posta şablonları ve panel ayarlarındaki
 * "Koşar Grup" metinlerini BF Pet'e çevirir. Yalnızca birebir eşleşen
 * metinler değişir; şifreli ayarlara dokunulmaz.
 */
return new class extends Migration
{
    private const REPLACEMENTS = [
        'Koşar Grup' => 'BF Pet',
        'Koşar Lacivert' => 'Lacivert',
    ];

    public function up(): void
    {
        if (Schema::hasTable('email_templates')) {
            $columns = ['subject', 'preheader', 'title', 'body', 'button_label', 'footer_note'];

            foreach (DB::table('email_templates')->get() as $row) {
                $changes = [];

                foreach ($columns as $column) {
                    $value = $row->{$column} ?? null;

                    if (is_string($value) && ($new = strtr($value, self::REPLACEMENTS)) !== $value) {
                        $changes[$column] = $new;
                    }
                }

                if ($changes !== []) {
                    DB::table('email_templates')->where('id', $row->id)->update($changes);
                }
            }
        }

        if (Schema::hasTable('settings')) {
            $rows = DB::table('settings')
                ->where('is_encrypted', false)
                ->where('value', 'like', '%Koşar%')
                ->get(['id', 'value']);

            foreach ($rows as $row) {
                $value = (string) $row->value;
                $new = strtr($value, self::REPLACEMENTS);

                if ($new !== $value) {
                    DB::table('settings')->where('id', $row->id)->update(['value' => $new]);
                }
            }
        }
    }

    public function down(): void
    {
        // Geri dönüş yok: marka metinleri bilinçli olarak değiştirildi.
    }
};
