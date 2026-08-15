<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('simple');
            $table->string('status', 20)->default('draft');

            $table->string('name');
            // URL: /urun/{slug}/ — degismemeli.
            $table->string('slug')->unique();
            $table->string('sku', 120)->nullable()->unique();
            $table->string('barcode', 60)->nullable();

            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();

            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();

            $table->decimal('regular_price', 12, 2)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->unsignedTinyInteger('tax_rate')->default(20);

            $table->boolean('manage_stock')->default(true);
            $table->integer('stock_quantity')->default(0);
            $table->string('stock_status', 20)->default('instock');
            $table->integer('low_stock_threshold')->nullable();
            $table->boolean('allow_backorders')->default(false);

            $table->decimal('weight', 10, 3)->nullable();
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();

            $table->boolean('is_featured')->default(false);
            $table->string('catalog_visibility', 20)->default('visible');
            $table->unsignedInteger('position')->default(0);

            // Fynode kart rozetleri ve mu-plugin kurallari.
            $table->boolean('free_shipping')->default(true);
            $table->boolean('show_installments')->default(true);
            $table->boolean('bulk_quote_enabled')->default(true);

            // Urun bazli FAQ; kaynakta FAQPage schema olarak yayinlaniyordu.
            $table->json('faq')->nullable();

            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'catalog_visibility']);
            $table->index(['stock_status', 'status']);
            $table->index('is_featured');
        });

        Schema::create('product_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 120)->nullable()->unique();
            $table->string('barcode', 60)->nullable();

            // Varyasyonu belirleyen ozellik secimleri: {"pa_renk": "beyaz"}.
            $table->json('attribute_values');

            $table->decimal('regular_price', 12, 2)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->boolean('manage_stock')->default(true);
            $table->integer('stock_quantity')->default(0);
            $table->string('stock_status', 20)->default('instock');

            $table->decimal('weight', 10, 3)->nullable();
            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);

            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['product_id', 'is_active']);
        });

        Schema::create('product_product_category', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_category_id'], 'product_category_primary');
        });

        Schema::create('product_product_tag', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_tag_id'], 'product_tag_primary');
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->nullable()->constrained()->cascadeOnDelete();

            // Global taksonomiye bagli olmayan, urune ozel ozellikler.
            $table->string('custom_name')->nullable();
            $table->json('custom_values')->nullable();

            $table->boolean('is_visible')->default(true);
            $table->boolean('is_variation')->default(false);
            $table->unsignedInteger('position')->default(0);

            $table->index(['product_id', 'position']);
        });

        Schema::create('attribute_value_product_attribute', function (Blueprint $table) {
            $table->foreignId('product_attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_attribute_id', 'attribute_value_id'], 'product_attribute_value_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_value_product_attribute');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_product_tag');
        Schema::dropIfExists('product_product_category');
        Schema::dropIfExists('product_variations');
        Schema::dropIfExists('products');
    }
};
