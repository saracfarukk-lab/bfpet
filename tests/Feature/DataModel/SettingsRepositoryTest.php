<?php

declare(strict_types=1);

namespace Tests\Feature\DataModel;

use App\Support\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private SettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings = $this->app->make(SettingsRepository::class);
    }

    public function test_values_keep_their_declared_type(): void
    {
        $this->settings->set('shop', 'free_shipping_min_total', 5000, 'float');
        $this->settings->set('shop', 'show_installments', true, 'bool');
        $this->settings->set('shop', 'max_quantity', 25, 'int');
        $this->settings->set('shop', 'banned_cities', ['Ankara', 'İzmir'], 'array');

        $this->assertSame(5000.0, $this->settings->get('shop', 'free_shipping_min_total'));
        $this->assertTrue($this->settings->get('shop', 'show_installments'));
        $this->assertSame(25, $this->settings->get('shop', 'max_quantity'));
        $this->assertSame(['Ankara', 'İzmir'], $this->settings->get('shop', 'banned_cities'));
    }

    public function test_missing_keys_return_the_default(): void
    {
        $this->assertNull($this->settings->get('shop', 'unknown'));
        $this->assertSame('fallback', $this->settings->get('shop', 'unknown', 'fallback'));
    }

    public function test_secret_values_are_encrypted_at_rest(): void
    {
        $this->settings->set('paytr', 'merchant_key', 'live-merchant-key', 'string', encrypted: true);

        $stored = (string) DB::table('settings')->where('key', 'merchant_key')->value('value');

        $this->assertStringNotContainsString('live-merchant-key', $stored);
        $this->assertSame('live-merchant-key', $this->settings->get('paytr', 'merchant_key'));
    }

    public function test_a_group_can_be_read_as_a_whole(): void
    {
        $this->settings->setMany('seo', [
            'default_title' => 'Koşar Grup',
            'noindex_search' => true,
        ], ['noindex_search' => ['cast' => 'bool']]);

        $this->assertSame(
            ['default_title' => 'Koşar Grup', 'noindex_search' => true],
            $this->settings->group('seo'),
        );
    }

    public function test_updating_a_value_refreshes_the_cache(): void
    {
        $this->settings->set('shop', 'title', 'Eski');
        $this->assertSame('Eski', $this->settings->get('shop', 'title'));

        $this->settings->set('shop', 'title', 'Yeni');
        $this->assertSame('Yeni', $this->settings->get('shop', 'title'));

        $this->settings->forget('shop', 'title');
        $this->assertNull($this->settings->get('shop', 'title'));
    }

    public function test_a_key_is_stored_once_per_group(): void
    {
        $this->settings->set('shop', 'title', 'Bir');
        $this->settings->set('shop', 'title', 'İki');

        $this->assertSame(1, DB::table('settings')->where('group', 'shop')->where('key', 'title')->count());
    }
}
