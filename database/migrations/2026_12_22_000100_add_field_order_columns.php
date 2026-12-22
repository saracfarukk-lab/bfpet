<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yabancı anahtar bilerek eklenmedi: SQLite'ta tabloyu yeniden kurar ve
        // dolu veritabanında bağlı kayıtları (adres, sipariş kalemi) riske atar.
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
            // Zayıf bağlantıda aynı siparişin iki kez kaydedilmesini engeller.
            $table->string('client_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['client_token']);
            $table->dropIndex(['created_by_user_id']);
            $table->dropColumn(['created_by_user_id', 'client_token']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['created_by_user_id']);
            $table->dropColumn('created_by_user_id');
        });
    }
};
