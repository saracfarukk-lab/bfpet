<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Storefront\WhatsApp;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    protected bool $seed = false;

    public function test_it_builds_a_wa_me_link_from_the_configured_number(): void
    {
        config(['kosar.site.whatsapp_number' => '905343451073']);

        $this->assertSame(
            'https://wa.me/905343451073',
            WhatsApp::url(),
        );
        $this->assertSame(
            'https://wa.me/905343451073?text='.rawurlencode('Merhaba'),
            WhatsApp::url('Merhaba'),
        );
    }

    public function test_it_normalizes_a_leading_zero_to_the_turkey_country_code(): void
    {
        config(['kosar.site.whatsapp_number' => '0534 345 10 73']);

        $this->assertSame('https://wa.me/905343451073', WhatsApp::url());
    }

    public function test_it_returns_null_when_no_number_is_configured(): void
    {
        config(['kosar.site.whatsapp_number' => '']);

        $this->assertNull(WhatsApp::url());
    }
}
