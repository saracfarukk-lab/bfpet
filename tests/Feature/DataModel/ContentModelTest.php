<?php

declare(strict_types=1);

namespace Tests\Feature\DataModel;

use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\UrlMap;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_published_at_the_root_level(): void
    {
        $page = Page::factory()->create(['slug' => 'hakkimizda']);

        $this->assertSame('/hakkimizda/', $page->url());
        $this->assertDatabaseHas('url_maps', [
            'path' => '/hakkimizda/',
            'routable_type' => $page->getMorphClass(),
            'routable_id' => $page->id,
        ]);
    }

    public function test_child_pages_inherit_the_parent_path(): void
    {
        $parent = Page::factory()->create(['slug' => 'kurumsal']);
        $child = Page::factory()->create(['parent_id' => $parent->id, 'slug' => 'iletisim']);

        $this->assertSame('/kurumsal/iletisim/', $child->url());
    }

    public function test_blog_posts_are_published_without_a_blog_prefix(): void
    {
        $post = Post::factory()->create(['slug' => '20-inc-vantilator-rehberi-2026']);

        $this->assertSame('/20-inc-vantilator-rehberi-2026/', $post->url());
        $this->assertDatabaseHas('url_maps', ['path' => '/20-inc-vantilator-rehberi-2026/']);
    }

    /**
     * Sayfa ve yazi sluglari ayni ad alanini paylasir; catisma url_maps
     * uzerindeki benzersizlik kisitiyla engellenir.
     */
    public function test_a_page_and_a_post_cannot_share_the_same_path(): void
    {
        Page::factory()->create(['slug' => 'vantilator-rehberi']);

        $this->expectException(QueryException::class);

        Post::factory()->create(['slug' => 'vantilator-rehberi']);
    }

    public function test_renaming_a_slug_moves_the_url_map_entry(): void
    {
        $post = Post::factory()->create(['slug' => 'eski-baslik']);

        $post->update(['slug' => 'yeni-baslik']);

        $this->assertSame(1, UrlMap::query()->count());
        $this->assertDatabaseHas('url_maps', ['path' => '/yeni-baslik/']);
    }

    public function test_deleting_content_removes_its_url_map_entry(): void
    {
        $post = Post::factory()->create(['slug' => 'silinecek-yazi']);

        $post->delete();

        $this->assertDatabaseMissing('url_maps', ['path' => '/silinecek-yazi/']);
    }

    public function test_url_maps_resolve_a_path_back_to_its_model(): void
    {
        $post = Post::factory()->create(['slug' => 'cozumlenecek-yazi']);

        $resolved = UrlMap::resolve('/cozumlenecek-yazi');

        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->routable->is($post));
    }

    public function test_path_normalization_keeps_the_trailing_slash(): void
    {
        $this->assertSame('/urun/vantilator/', UrlMap::normalize('urun/vantilator'));
        $this->assertSame('/urun/vantilator/', UrlMap::normalize('/urun/vantilator/'));
        $this->assertSame('/urun/vantilator/', UrlMap::normalize('https://kosargrup.com/urun/vantilator/?utm=x'));
        $this->assertSame('/', UrlMap::normalize('/'));
    }

    public function test_scheduled_posts_stay_out_of_the_published_scope(): void
    {
        Post::factory()->count(2)->create();
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $this->assertSame(2, Post::query()->published()->count());
    }

    public function test_post_author_falls_back_to_the_organization(): void
    {
        $post = Post::factory()->create(['author_name' => null, 'author_id' => null]);

        $this->assertSame(config('kosar.site.organization_name'), $post->displayAuthor());
    }

    public function test_posts_can_be_grouped_under_categories(): void
    {
        $post = Post::factory()->create();
        $category = PostCategory::factory()->create();

        $post->categories()->attach($category);

        $this->assertTrue($post->categories()->get()->contains($category));
    }

    public function test_seo_meta_is_optional_and_returns_an_empty_record(): void
    {
        $page = Page::factory()->create();

        $this->assertFalse($page->seo()->exists);
        $this->assertNull($page->seo()->title);
    }

    public function test_robots_directive_is_built_from_the_indexing_flags(): void
    {
        $page = Page::factory()->create();
        $page->seoMeta()->create([
            'title' => 'Hakkımızda',
            'is_indexable' => true,
            'is_followable' => true,
            'robots_advanced' => ['max-snippet' => '-1', 'max-image-preview' => 'large'],
        ]);

        $this->assertSame(
            'index, follow, max-snippet:-1, max-image-preview:large',
            $page->fresh()->seo()->robotsDirective(),
        );
    }

    public function test_noindex_pages_report_the_negative_directive(): void
    {
        $meta = new SeoMeta(['is_indexable' => false, 'is_followable' => false]);

        $this->assertSame('noindex, nofollow', $meta->robotsDirective());
    }

    public function test_regex_redirects_resolve_back_references(): void
    {
        $redirect = new Redirect([
            'source_path' => '#^/urun-kategori/eski/(.*)$#',
            'target_path' => '/urun-kategori/yeni/$1',
            'is_regex' => true,
            'status_code' => 301,
        ]);

        $this->assertTrue($redirect->matches('/urun-kategori/eski/vantilator/'));
        $this->assertSame('/urun-kategori/yeni/vantilator/', $redirect->resolveTarget('/urun-kategori/eski/vantilator/'));
        $this->assertFalse($redirect->matches('/urun-kategori/baska/'));
    }

    public function test_plain_redirects_match_exactly(): void
    {
        $redirect = new Redirect([
            'source_path' => '/eski-sayfa/',
            'target_path' => '/yeni-sayfa/',
            'status_code' => 301,
        ]);

        $this->assertTrue($redirect->matches('/eski-sayfa/'));
        $this->assertFalse($redirect->matches('/eski-sayfa'));
        $this->assertSame('/yeni-sayfa/', $redirect->resolveTarget('/eski-sayfa/'));
    }
}
