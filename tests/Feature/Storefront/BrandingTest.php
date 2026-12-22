<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\EmailTemplate;
use App\Models\Page;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_shows_bf_pet_and_no_legacy_brand(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('BF Pet', $html);
        $this->assertStringNotContainsString('Koşar', $html);
        $this->assertStringNotContainsString('kosargrup', $html);
    }

    public function test_empty_contact_details_and_socials_are_hidden(): void
    {
        config([
            'kosar.site.organization_phone' => '',
            'kosar.site.organization_email' => '',
            'kosar.site.social' => ['facebook' => '', 'x' => '', 'instagram' => '', 'linkedin' => ''],
        ]);
        Page::factory()->create(['slug' => 'iletisim', 'title' => 'İletişim']);

        $this->get('/iletisim/')
            ->assertOk()
            ->assertDontSee('Bizi takip edin.')
            ->assertDontSee('mailto:', false)
            ->assertDontSee('kosar.grup', false);
    }

    public function test_configured_social_links_are_shown(): void
    {
        config(['kosar.site.social' => ['instagram' => 'https://www.instagram.com/bfpet-ornek/']]);
        Page::factory()->create(['slug' => 'iletisim', 'title' => 'İletişim']);

        $this->get('/iletisim/')
            ->assertOk()
            ->assertSee('Bizi takip edin.')
            ->assertSee('https://www.instagram.com/bfpet-ornek/', false);
    }

    public function test_default_email_templates_use_bf_pet(): void
    {
        $text = (string) json_encode(EmailTemplate::defaults(), JSON_UNESCAPED_UNICODE);

        $this->assertStringNotContainsString('Koşar', $text);
        $this->assertStringContainsString('BF Pet', $text);
    }

    public function test_rebrand_migration_updates_stored_texts(): void
    {
        DB::table('email_templates')->insert([
            'key' => 'eski_sablon',
            'name' => 'Eski',
            'subject' => 'Koşar Grup duyurusu',
            'body' => 'Merhaba, Koşar Grup ekibi.',
            'footer_note' => 'Koşar Grup bülteni',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('settings')->insert([
            'group' => 'storefront',
            'key' => 'logo_text',
            'value' => 'Koşar Grup',
            'cast' => 'string',
            'is_encrypted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_18_000100_rebrand_stored_texts_to_bf_pet.php');
        $migration->up();

        $template = DB::table('email_templates')->where('key', 'eski_sablon')->first();
        $this->assertSame('BF Pet duyurusu', $template->subject);
        $this->assertSame('Merhaba, BF Pet ekibi.', $template->body);
        $this->assertSame('BF Pet bülteni', $template->footer_note);
        $this->assertSame('BF Pet', DB::table('settings')->where('key', 'logo_text')->value('value'));
    }

    public function test_local_demo_seeder_creates_the_contact_page(): void
    {
        $this->seed(LocalDemoSeeder::class);

        $this->get('/iletisim/')
            ->assertOk()
            ->assertSee('İletişim Bilgileri')
            ->assertSee('BF Pet');
    }
}
