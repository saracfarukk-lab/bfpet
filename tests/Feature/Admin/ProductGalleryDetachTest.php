<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductGalleryDetachTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_media_can_be_detached_from_product_form(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create();
        $gallery = Media::factory()->create();
        $featured = Media::factory()->create();

        $product->attachMedia($featured, Product::MEDIA_FEATURED, 0);
        $product->attachMedia($gallery, Product::MEDIA_GALLERY, 0);

        $this->actingAs($user)
            ->from(route('admin.products.edit', $product))
            ->delete(route('admin.products.gallery.destroy', [$product, $gallery]))
            ->assertRedirect(route('admin.products.edit', $product));

        $product->refresh()->load('media');

        $this->assertFalse(
            $product->media()->whereKey($gallery->id)->wherePivot('role', Product::MEDIA_GALLERY)->exists()
        );
        $this->assertDatabaseHas('media', ['id' => $gallery->id]);
        $this->assertTrue(
            $product->media()->whereKey($featured->id)->wherePivot('role', Product::MEDIA_FEATURED)->exists()
        );
    }

    public function test_featured_media_cannot_be_removed_via_gallery_destroy(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create();
        $featured = Media::factory()->create();
        $product->attachMedia($featured, Product::MEDIA_FEATURED, 0);

        $this->actingAs($user)
            ->delete(route('admin.products.gallery.destroy', [$product, $featured]))
            ->assertNotFound();

        $this->assertTrue(
            $product->fresh()->media()->whereKey($featured->id)->exists()
        );
    }

    public function test_gallery_destroy_requires_products_manage(): void
    {
        $user = User::factory()
            ->withPermissions([Permissions::DASHBOARD_VIEW, Permissions::PRODUCTS_VIEW])
            ->create();
        $product = Product::factory()->create();
        $gallery = Media::factory()->create();
        $product->attachMedia($gallery, Product::MEDIA_GALLERY, 0);

        $this->actingAs($user)
            ->delete(route('admin.products.gallery.destroy', [$product, $gallery]))
            ->assertForbidden();
    }
}
