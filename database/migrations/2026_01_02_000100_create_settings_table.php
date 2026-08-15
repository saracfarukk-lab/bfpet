<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panelden yonetilebilen ayarlar. Gizli degerler is_encrypted ile
        // isaretlenir ve uygulama anahtariyla sifrelenmis olarak saklanir.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60);
            $table->string('key', 120);
            $table->longText('value')->nullable();
            $table->string('cast', 20)->default('string');
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();

            $table->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
