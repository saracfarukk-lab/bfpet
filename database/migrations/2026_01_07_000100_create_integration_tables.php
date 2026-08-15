<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Ortak Panel (panel.kosarvantilator.com) gonderim durumu.
         * Kaynakta bu bilgi siparis meta'sinda dagiliktir; burada tek tabloda
         * toplanir ki panelden "manuel tekrar gonder" yapilabilsin.
         */
        Schema::create('common_panel_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // pending | sent | failed | skipped
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('remote_id')->nullable();

            // Ayni yuk tekrar gonderilmesin diye idempotency anahtari.
            $table->string('payload_hash', 64)->nullable();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->text('last_error')->nullable();
            $table->boolean('was_dry_run')->default(false);

            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique('order_id');
            $table->index(['status', 'next_attempt_at']);
        });

        /*
         * Tek pazaryeri servis katmani. Kaynakta ayni is uc yerde yapiliyordu
         * (api-isarud plugin, kosar-*-sync MU-pluginleri, kosar-pazaryeri).
         * Burada tek sema kullanilir; eski/cift entegrasyon birakilmaz.
         */
        Schema::create('marketplace_accounts', function (Blueprint $table) {
            $table->id();
            // trendyol | hepsiburada | pazarama | n11 | akakce
            $table->string('marketplace', 30)->unique();
            $table->string('label');
            $table->boolean('is_active')->default(false);

            // Sifrelenmis olarak saklanir; Git'e veya loga dusmez.
            $table->text('credentials')->nullable();

            $table->decimal('price_markup', 8, 2)->default(0);
            $table->string('price_markup_type', 10)->default('percent');
            $table->boolean('include_tax')->default(false);
            $table->unsignedTinyInteger('vat_rate')->default(20);

            $table->boolean('sync_price_stock')->default(false);
            $table->boolean('sync_orders')->default(false);

            $table->timestamp('last_order_fetch_at')->nullable();
            $table->timestamp('last_price_stock_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::create('marketplace_categories', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 30);
            $table->string('remote_id', 100);
            $table->string('name');
            $table->string('parent_remote_id', 100)->nullable();
            $table->text('path')->nullable();
            $table->boolean('is_leaf')->default(true);
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->unique(['marketplace', 'remote_id'], 'marketplace_categories_unique');
            $table->index(['marketplace', 'parent_remote_id'], 'marketplace_categories_parent');
        });

        Schema::create('marketplace_category_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_category_id')->constrained()->cascadeOnDelete();
            $table->string('marketplace', 30);
            $table->string('remote_id', 100);
            $table->string('remote_name');
            $table->timestamps();

            $table->unique(['product_category_id', 'marketplace'], 'marketplace_category_maps_unique');
        });

        Schema::create('marketplace_brand_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('marketplace', 30);
            $table->string('remote_id', 100);
            $table->string('remote_name');
            $table->timestamps();

            $table->unique(['brand_id', 'marketplace'], 'marketplace_brand_maps_unique');
        });

        /*
         * Pazaryeri kategorisi icin zorunlu ozellik tanimlari ve varsayilan
         * degerleri. Urunde deger bulunamazsa bu varsayilanlar kullanilir;
         * yine de eksikse gonderim on kontrolde durdurulur.
         */
        Schema::create('marketplace_category_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 30);
            $table->string('remote_category_id', 100);
            $table->string('attribute_remote_id', 100);
            $table->string('attribute_name');
            $table->string('value_remote_id', 100)->nullable();
            $table->string('value_text', 500)->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('allows_custom_value')->default(false);
            $table->timestamps();

            $table->unique(
                ['marketplace', 'remote_category_id', 'attribute_remote_id'],
                'marketplace_category_attributes_unique'
            );
            $table->index(['marketplace', 'remote_category_id'], 'marketplace_category_attributes_lookup');
        });

        Schema::create('marketplace_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('marketplace', 30);

            // Batch id, job id, SKU veya uzak urun kimligi olabilir.
            $table->string('remote_reference', 190)->nullable();
            // none | pending | sent | error | skipped
            $table->string('status', 20)->default('pending');

            $table->decimal('last_price', 12, 2)->nullable();
            $table->integer('last_stock')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            // Urun bazli fiyat marji; bos ise hesap marketplace_accounts'tan gelir.
            $table->decimal('price_markup', 8, 2)->nullable();
            $table->string('price_markup_type', 10)->nullable();

            $table->json('attribute_overrides')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'marketplace'], 'marketplace_products_unique');
            $table->index(['marketplace', 'status'], 'marketplace_products_status');
            $table->index('next_retry_at');
        });

        Schema::create('marketplace_orders', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 30);
            $table->string('remote_order_id', 120);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // new | imported | failed | ignored
            $table->string('status', 20)->default('new');
            $table->string('remote_status', 100)->nullable();
            $table->json('payload')->nullable();
            $table->text('import_error')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['marketplace', 'remote_order_id'], 'marketplace_orders_unique');
            $table->index(['status', 'created_at']);
        });

        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            // trendyol | hepsiburada | pazarama | n11 | akakce | common_panel | paytr | nkolay | telegram
            $table->string('channel', 40);
            $table->string('level', 10)->default('info');
            $table->string('action', 120)->nullable();
            $table->text('message');
            $table->json('context')->nullable();
            $table->nullableMorphs('subject');
            $table->boolean('was_dry_run')->default(false);
            $table->timestamps();

            $table->index(['channel', 'level', 'created_at'], 'integration_logs_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('marketplace_orders');
        Schema::dropIfExists('marketplace_products');
        Schema::dropIfExists('marketplace_category_attributes');
        Schema::dropIfExists('marketplace_brand_maps');
        Schema::dropIfExists('marketplace_category_maps');
        Schema::dropIfExists('marketplace_categories');
        Schema::dropIfExists('marketplace_accounts');
        Schema::dropIfExists('common_panel_dispatches');
    }
};
