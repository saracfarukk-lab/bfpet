<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Auth\Permissions;
use App\Support\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_update_storefront_settings_without_touching_live_flags(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Duyuru şeridi', false)
            ->assertDontSee('KOSAR_ALLOW_LIVE_WRITES', false);

        $this->actingAs($user)
            ->put(route('admin.settings.update'), [
                'storefront' => [
                    'announcement' => 'Aynı gün kargo deneme',
                ],
            ])
            ->assertRedirect();

        $this->assertSame(
            'Aynı gün kargo deneme',
            app(SettingsRepository::class)->get('storefront', 'announcement'),
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('Aynı gün kargo deneme', false);

        $this->assertFalse((bool) config('kosar.safety.allow_live_writes'));
    }

    public function test_a_content_editor_cannot_open_settings(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        $this->actingAs($editor)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_storefront_preview_does_not_persist_until_save(): void
    {
        $user = User::factory()->superAdmin()->create();
        $repo = app(SettingsRepository::class);
        $repo->set('storefront', 'announcement', 'Yayınlanmış duyuru');

        $this->actingAs($user)
            ->put(route('admin.preview.start'), [
                'storefront' => [
                    'announcement' => 'Draft önizleme duyurusu',
                ],
            ])
            ->assertRedirect('/');

        $this->assertSame('Yayınlanmış duyuru', $repo->get('storefront', 'announcement'));
        $this->assertTrue(\Illuminate\Support\Facades\Cookie::hasQueued(\App\Support\Settings\StorefrontPreview::COOKIE));

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Draft önizleme duyurusu', false)
            ->assertSee('Ayar önizleme', false)
            ->assertDontSee('Yayınlanmış duyuru', false);

        $this->actingAs($user)
            ->post(route('admin.preview.stop'))
            ->assertRedirect(route('admin.settings.edit'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Yayınlanmış duyuru', false)
            ->assertDontSee('Draft önizleme duyurusu', false);
    }
}
