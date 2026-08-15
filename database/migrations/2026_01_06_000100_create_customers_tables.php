<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();

            /*
             * WordPress parolalari phpass ($P$...) veya WP 6.8+ `$wp$2y$`
             * (SHA-384 + bcrypt) formatindadir. Hash oldugu gibi tasinir;
             * ilk basarili giriste Laravel bcrypt'ine yukseltilir.
             */
            $table->string('password')->nullable();
            $table->string('legacy_password_hash')->nullable();
            $table->boolean('password_needs_rehash')->default(false);

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('accepts_marketing')->default(false);

            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();

            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('shipping');
            $table->string('label')->nullable();

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('company')->nullable();
            $table->string('address_line_1', 500)->nullable();
            $table->string('address_line_2', 500)->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('postcode', 20)->nullable();
            $table->string('country', 2)->default('TR');
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();

            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['customer_id', 'type']);
        });

        Schema::create('customer_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
