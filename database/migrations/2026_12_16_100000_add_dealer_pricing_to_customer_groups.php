<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_groups', function (Blueprint $table) {
            // Liste fiyatından düşülecek yüzde (0–100). 0 = iskonto yok.
            $table->decimal('discount_rate', 5, 2)->default(0)->after('badge_color');
        });

        Schema::create('customer_group_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained()->cascadeOnDelete();
            // NULL değerler unique index'te ayrışmadığı için 0 = ürün geneli.
            $table->unsignedBigInteger('variation_key')->default(0);
            $table->decimal('price', 12, 2);
            $table->timestamps();

            $table->unique(['customer_group_id', 'product_id', 'variation_key'], 'cgp_group_product_variation_unique');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_group_prices');

        Schema::table('customer_groups', function (Blueprint $table) {
            $table->dropColumn('discount_rate');
        });
    }
};
