<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('description')->nullable();
            // percent | fixed_cart | fixed_product | free_shipping
            $table->string('type', 30)->default('percent');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('minimum_total', 12, 2)->nullable();
            $table->decimal('maximum_total', 12, 2)->nullable();
            $table->boolean('grants_free_shipping')->default(false);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_limit_per_customer')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('restrictions')->nullable();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Eski siparis numaralari korunur; yeni siparislere devam edilir.
            $table->string('number', 40)->unique();

            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('currency', 3)->default('TRY');

            $table->decimal('items_subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            $table->string('coupon_code', 60)->nullable();

            $table->string('payment_method', 60)->nullable();
            $table->string('payment_method_title')->nullable();
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->string('shipping_method', 60)->nullable();
            $table->string('shipping_method_title')->nullable();
            $table->boolean('is_free_shipping')->default(false);

            // Siparis anindaki adresler; musteri sonradan degistirse de sabit kalir.
            $table->json('billing_address')->nullable();
            $table->json('shipping_address')->nullable();

            // Kurumsal fatura (_wc_other/kosargrup/... karsiligi)
            $table->boolean('is_corporate')->default(false);
            $table->string('company_title')->nullable();
            $table->string('tax_office')->nullable();
            $table->string('tax_number', 40)->nullable();
            $table->text('invoice_address')->nullable();

            $table->text('customer_note')->nullable();
            $table->string('created_via', 30)->default('checkout');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'placed_at']);
            $table->index('customer_id');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained()->nullOnDelete();

            // Urun silinse bile siparis kalemi okunabilir kalmali.
            $table->string('name');
            $table->string('sku', 120)->nullable();

            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_customer_visible')->default(false);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 40);
            $table->string('status', 30)->default('pending');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('TRY');
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->string('provider_reference')->nullable();
            $table->text('failure_reason')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->boolean('was_dry_run')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['gateway', 'status']);
            $table->index('provider_reference');
        });

        /*
         * Odeme saglayici callback'lerinin tekrar islenmesini engeller.
         * Ayni (gateway, reference, imza) ucusu bir kez islenebilir.
         */
        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 40);
            $table->string('reference', 190);
            $table->string('signature', 190)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('result', 30)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'reference', 'signature'], 'payment_callbacks_unique');
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('carrier', 60)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        /*
         * Odeme tamamlanana kadar stogu tutar. expires_at gecen kayitlar
         * zamanlanmis is tarafindan serbest birakilir.
         */
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('cart_token', 64)->nullable();
            $table->unsignedInteger('quantity');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'released_at']);
            $table->index('expires_at');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained()->cascadeOnDelete();
            // order | manual | import | marketplace | return
            $table->string('reason', 40);
            $table->integer('quantity_change');
            $table->integer('quantity_after');
            $table->nullableMorphs('reference');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 60)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained()->cascadeOnDelete();

            /*
             * NULL degerler benzersizlik kisitini bozar: varyasyonsuz bir urun
             * ayni sepete iki kez eklenebilirdi. variation_key, varyasyon yoksa
             * 0 tutulur ve kisit her durumda calisir.
             */
            $table->unsignedBigInteger('variation_key')->default(0);

            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'variation_key'], 'cart_items_unique');
        });

        Schema::create('bulk_quotes', function (Blueprint $table) {
            $table->id();
            // TKL-YYYYMMDD-#### bicimi kaynaktan korunur.
            $table->string('reference', 40)->unique();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->nullable();

            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone', 40);
            $table->string('email');
            $table->string('city')->nullable();
            $table->string('sector')->nullable();
            $table->text('note')->nullable();
            $table->boolean('kvkk_accepted')->default(false);

            $table->string('status', 30)->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('internal_note')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_quotes');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payment_callbacks');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_notes');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
    }
};
