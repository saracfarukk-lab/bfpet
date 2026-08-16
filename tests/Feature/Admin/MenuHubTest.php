<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_index_ensures_storefront_slots(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('Menü / footer hub', false)
            ->assertSee('header', false)
            ->assertSee('footer_legal', false);

        $this->assertDatabaseHas('menus', ['location' => 'header']);
        $this->assertDatabaseHas('menus', ['location' => 'footer']);
        $this->assertDatabaseHas('menus', ['location' => 'footer_legal']);
        $this->assertSame(3, Menu::query()->count());
    }
}
