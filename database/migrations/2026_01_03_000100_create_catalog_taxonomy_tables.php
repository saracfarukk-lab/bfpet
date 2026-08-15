<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedBigInteger('legacy_term_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug');

            /*
             * WooCommerce kategori URL'leri hiyerarsiktir:
             * /urun-kategori/vantilator/sanayi-tipi-vantilator/
             * path, bastan sona slug zinciridir ve tek sorguda cozulur.
             */
            $table->string('path', 500)->unique();
            $table->unsignedTinyInteger('depth')->default(0);

            $table->text('description')->nullable();

            /*
             * Rank Math/MU-plugin tarafindan uretilen uzun SEO metni
             * (kg_long_description). Urun listesinin ALTINDA yayinlanir.
             */
            $table->longText('long_description')->nullable();

            // Kategoride gorunur tek H1. Gizli H1 kopyalanmaz.
            $table->string('heading', 255)->nullable();

            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->unsignedBigInteger('legacy_term_id')->nullable()->unique();
            $table->timestamps();

            $table->unique(['parent_id', 'slug']);
            $table->index('parent_id');
        });

        Schema::create('product_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('legacy_term_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // WooCommerce global ozellik taksonomisi: pa_marka, pa_renk...
            $table->string('legacy_taxonomy', 120)->nullable()->unique();
            $table->string('type', 20)->default('select');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value');
            $table->string('slug');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedBigInteger('legacy_term_id')->nullable()->unique();
            $table->timestamps();

            $table->unique(['attribute_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_values');
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('product_tags');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('brands');
    }
};
