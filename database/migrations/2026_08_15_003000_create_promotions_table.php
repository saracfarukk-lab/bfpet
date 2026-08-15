<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 40)->default('percent');
            $table->decimal('value', 12, 2)->nullable();
            $table->unsignedInteger('buy_qty')->nullable();
            $table->unsignedInteger('free_qty')->nullable();
            $table->decimal('min_cart', 12, 2)->nullable();
            $table->boolean('auto_apply')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->integer('priority')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
