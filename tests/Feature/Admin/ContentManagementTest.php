<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_published_at_the_root_and_keep_a_url_map(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.pages.store'), [
                'title' => 'Hakkımızda',
                'status' => ContentStatus::Published->value,
                'template' => 'default',
            ])
            ->assertRedirect();

        $page = Page::query()->where('slug', 'hakkimizda')->first();
        $this->assertSame('/hakkimizda/', $page?->url());
        $this->assertDatabaseHas('url_maps', ['path' => '/hakkimizda/']);
    }

    public function test_a_blog_post_cannot_reuse_a_page_path(): void
    {
        $user = User::factory()->superAdmin()->create();
        Page::factory()->create(['slug' => 'vantilator-rehberi']);

        $this->actingAs($user)
            ->post(route('admin.posts.store'), [
                'title' => 'Vantilatör Rehberi',
                'slug' => 'vantilator-rehberi',
                'status' => ContentStatus::Published->value,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_a_blog_post_is_saved_without_a_blog_prefix(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.posts.store'), [
                'title' => '20 inç vantilatör rehberi 2026',
                'status' => ContentStatus::Published->value,
                'author_name' => 'Koşar Grup',
            ])
            ->assertRedirect();

        $post = Post::query()->first();
        $this->assertSame('/20-inc-vantilator-rehberi-2026/', $post?->url());
        $this->assertSame('Koşar Grup', $post->displayAuthor());
    }

    public function test_media_can_be_uploaded_and_legacy_files_cannot_be_deleted(): void
    {
        Storage::fake('media');
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.media.store'), [
                'files' => [UploadedFile::fake()->image('vantilator.jpg', 800, 800)],
            ])
            ->assertRedirect();

        $media = Media::query()->first();
        $this->assertNotNull($media);
        Storage::disk('media')->assertExists($media->path);

        $legacy = Media::factory()->legacy('2024/05/eski.jpg')->create();

        $this->actingAs($user)
            ->delete(route('admin.media.destroy', $legacy))
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media', ['id' => $legacy->id]);
    }

    public function test_a_menu_item_can_point_to_a_page(): void
    {
        $user = User::factory()->superAdmin()->create();
        $page = Page::factory()->create(['slug' => 'iletisim']);

        $this->actingAs($user)
            ->post(route('admin.menus.store'), [
                'name' => 'Ana menü',
                'location' => 'header',
            ])
            ->assertRedirect();

        $menu = Menu::query()->first();

        $this->actingAs($user)
            ->put(route('admin.menus.update', $menu), [
                'name' => 'Ana menü',
                'items' => [
                    ['label' => 'İletişim', 'link' => 'page:'.$page->id, 'target' => '_self'],
                    ['label' => 'Dış bağlantı', 'link' => 'https://example.com', 'target' => '_blank'],
                ],
            ])
            ->assertRedirect(route('admin.menus.edit', $menu));

        $item = $menu->items()->first();
        $this->assertSame(Page::class, $item?->linkable_type);
        $this->assertSame('/iletisim/', $item->resolvedUrl());
    }

    public function test_an_unauthorized_user_cannot_open_content_screens(): void
    {
        $user = User::factory()->withPermissions([Permissions::DASHBOARD_VIEW])->create();

        $this->actingAs($user)->get(route('admin.pages.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.posts.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.media.index'))->assertForbidden();
    }
}
