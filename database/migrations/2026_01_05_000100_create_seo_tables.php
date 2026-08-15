<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Rank Math post/term meta karsiligi. Her icerik turu icin tek kayit.
         * Schema tek kaynaktan uretilir; tema + Rank Math + MU-plugin
         * yinelemesi burada birlestirilir.
         */
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->morphs('seoable');

            $table->string('title', 255)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('canonical', 500)->nullable();

            $table->boolean('is_indexable')->default(true);
            $table->boolean('is_followable')->default(true);
            // max-snippet, max-image-preview gibi ek yonergeler.
            $table->json('robots_advanced')->nullable();

            $table->string('og_title', 255)->nullable();
            $table->string('og_description', 500)->nullable();
            $table->foreignId('og_image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('twitter_card', 40)->nullable();

            $table->string('breadcrumb_title', 255)->nullable();
            $table->string('focus_keyword', 255)->nullable();

            // Uretilen schema'yi tamamen degistirir; bos ise renderer uretir.
            $table->json('schema_override')->nullable();
            // Uretilen schema'ya eklenir (orn. FAQPage).
            $table->json('schema_additional')->nullable();

            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id'], 'seo_meta_seoable_unique');
        });

        /*
         * Kok seviyeli URL'lerin tek cozum tablosu. Sayfa, blog yazisi ve
         * ozel hub adresleri ayni ad alanini paylastigi icin catisma burada
         * benzersizlik kisitiyla engellenir.
         */
        Schema::create('url_maps', function (Blueprint $table) {
            $table->id();
            // Basta ve sonda "/" ile normalize edilir: /hakkimizda/
            $table->string('path', 500)->unique();
            $table->morphs('routable');
            $table->timestamps();

            $table->index(['routable_type', 'routable_id'], 'url_maps_routable_lookup');
        });

        /*
         * 301/302/410 yonlendirmeleri. Kaynaklar:
         * - Rank Math wp_rank_math_redirections
         * - MU-plugin sabit kurallari (D500, yanlis D750, sanayi hub)
         * - Panelden elle eklenenler
         */
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('source_path', 500);
            $table->string('target_path', 500)->nullable();
            $table->unsignedSmallInteger('status_code')->default(301);

            // Regex kurallari exact eslesmeden sonra sirayla denenir.
            $table->boolean('is_regex')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);

            // rankmath | mu-plugin | manual | import
            $table->string('source', 30)->default('manual');
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();

            $table->unique(['source_path', 'is_regex'], 'redirects_source_unique');
            $table->index(['is_active', 'is_regex', 'position']);
        });

        /*
         * Canli site URL baseline'i. Gecis oncesi ve sonrasi bu tablo
         * karsilastirilarak SEO fark raporu uretilir (Asama 5 ve 11).
         */
        Schema::create('seo_baselines', function (Blueprint $table) {
            $table->id();
            // 'live' = kosargrup.com, 'laravel' = yeni uygulama
            $table->string('snapshot', 40);
            $table->string('path', 500);

            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('final_url', 500)->nullable();
            $table->string('title', 500)->nullable();
            $table->string('meta_description', 1000)->nullable();
            $table->string('h1', 500)->nullable();
            $table->unsignedSmallInteger('h1_count')->nullable();
            $table->string('canonical', 500)->nullable();
            $table->string('robots', 255)->nullable();
            $table->json('open_graph')->nullable();
            $table->json('schema_types')->nullable();
            $table->json('schema_raw')->nullable();
            $table->json('breadcrumb')->nullable();
            $table->json('internal_links')->nullable();
            $table->json('images')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->unique(['snapshot', 'path'], 'seo_baselines_snapshot_path_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_baselines');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('url_maps');
        Schema::dropIfExists('seo_meta');
    }
};
