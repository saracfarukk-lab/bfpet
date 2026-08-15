<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 40)->default('public');

            /*
             * Eski gorsel adresleri korunmali. legacy_path, WordPress'teki
             * wp-content/uploads altindaki goreli yoldur (orn. 2026/05/urun.jpg)
             * ve dosya ayni adresten sunulur.
             */
            $table->string('path', 500);
            $table->string('legacy_path', 500)->nullable();

            $table->string('filename', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            $table->string('alt', 500)->nullable();
            $table->string('title', 255)->nullable();
            $table->text('caption')->nullable();

            // WordPress'in urettigi boyutlar (thumbnail, medium, large...).
            $table->json('sizes')->nullable();

            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('legacy_path');
            $table->index('mime_type');
        });

        // Polimorfik medya baglantisi: one cikan gorsel, galeri, kategori gorseli.
        Schema::create('mediables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->morphs('mediable');
            $table->string('role', 40)->default('gallery');
            $table->unsignedInteger('position')->default(0);

            $table->unique(['media_id', 'mediable_type', 'mediable_id', 'role'], 'mediables_unique');
            $table->index(['mediable_type', 'mediable_id', 'role', 'position'], 'mediables_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mediables');
        Schema::dropIfExists('media');
    }
};
