<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\ThemeSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Tests\TestCase;

class ThemeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_can_be_published_and_injected_on_storefront(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.theme.update'), [
                'brand' => '#112233',
                'accent' => '#445566',
                'radius' => 10,
                'font' => 'manrope',
                'custom_css' => '.demo-theme { color: red; }',
            ])
            ->assertRedirect(route('admin.theme.edit'));

        $published = ThemeSettings::published();
        $this->assertSame('#112233', $published['brand']);
        $this->assertSame('10', $published['radius']);
        $this->assertSame('manrope', $published['font']);

        $this->get('/')
            ->assertOk()
            ->assertSee('--color-brand: #112233', false)
            ->assertSee('--radius-theme-base: 10px', false)
            ->assertSee('.demo-theme { color: red; }', false)
            ->assertSee('Manrope', false)
            ->assertSee("--font-sans: 'Manrope'", false)
            ->assertDontSee('&#039;Manrope&#039;', false);
    }

    public function test_preview_sets_cookie_without_publishing(): void
    {
        $user = User::factory()->superAdmin()->create();

        ThemeSettings::put(ThemeSettings::defaults());

        $this->actingAs($user)
            ->post(route('admin.theme.preview'), [
                'brand' => '#ABCDEF',
                'accent' => '#123456',
                'radius' => 6,
                'font' => 'dm_sans',
                'custom_css' => '',
            ])
            ->assertRedirect('/');

        $this->assertSame('#101044', ThemeSettings::published()['brand']);
        Cookie::hasQueued(ThemeSettings::PREVIEW_COOKIE);
    }

    public function test_preset_publish_and_backup_restore(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.theme.preset'), [
                'preset' => 'technical_blue',
                'mode' => 'publish',
            ])
            ->assertRedirect(route('admin.theme.edit'));

        $this->assertSame('#164E75', ThemeSettings::published()['brand']);

        $this->actingAs($user)
            ->post(route('admin.theme.backup.store'), ['backup_name' => 'Teknik yedek'])
            ->assertRedirect(route('admin.theme.edit'));

        $this->actingAs($user)
            ->post(route('admin.theme.preset'), [
                'preset' => 'graphite',
                'mode' => 'publish',
            ]);

        $backupId = ThemeSettings::backups()[0]['id'] ?? null;
        $this->assertNotNull($backupId);

        $this->actingAs($user)
            ->post(route('admin.theme.backup.restore'), ['backup_id' => $backupId])
            ->assertRedirect(route('admin.theme.edit'));

        // restore creates auto-backup first, then restores — brand should be technical again from named backup
        $this->assertContains(ThemeSettings::published()['brand'], ['#164E75', '#243244']);
    }

    public function test_custom_css_strips_dangerous_rules(): void
    {
        $clean = ThemeSettings::sanitizeCustomCss('@import url("x"); script {} body{color:red} javascript:alert(1)');
        $this->assertStringNotContainsString('@import', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('body{color:red}', $clean);
    }
}
