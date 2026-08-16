<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_hub_lists_permitted_links(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.storefront-hub'))
            ->assertOk()
            ->assertSee('Vitrin merkezi', false)
            ->assertSee('Ana sayfa düzenleyici', false)
            ->assertSee('Tema yönetimi', false)
            ->assertSee(route('admin.theme.edit'), false)
            ->assertSee(route('admin.home-banners.builder'), false);
    }

    public function test_storefront_hub_hides_cards_without_permission(): void
    {
        $user = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_MEDIA,
        ])->create();

        $this->actingAs($user)
            ->get(route('admin.storefront-hub'))
            ->assertOk()
            ->assertSee('Medya', false)
            ->assertDontSee('Tema yönetimi', false)
            ->assertDontSee('Ana sayfa düzenleyici', false);
    }
}
