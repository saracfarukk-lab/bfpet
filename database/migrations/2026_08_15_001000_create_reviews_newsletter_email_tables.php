<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name', 120);
            $table->string('email', 190)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 190)->nullable();
            $table->text('body');
            $table->boolean('approved')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'approved']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('average_rating', 3, 2)->default(0)->after('bulk_quote_enabled');
            $table->unsignedInteger('review_count')->default(0)->after('average_rating');
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->boolean('active')->default(true);
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 160);
            $table->string('subject', 255);
            $table->string('preheader', 255)->nullable();
            $table->string('title', 255)->nullable();
            $table->text('body');
            $table->boolean('body_is_html')->default(false);
            $table->string('button_label', 120)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->string('footer_note', 500)->nullable();
            $table->json('settings')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('email_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('email_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 190);
            $table->string('subject', 255);
            $table->text('body');
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('newsletter_subscribers');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['average_rating', 'review_count']);
        });

        Schema::dropIfExists('product_reviews');
    }
};
