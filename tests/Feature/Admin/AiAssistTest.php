<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use App\Services\Ai\OpenAiService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_endpoint_works_without_openai_key(): void
    {
        $user = User::factory()->superAdmin()->create();
        Product::factory()->create(['slug' => 'ayakli-vantilator']);

        $this->actingAs($user)
            ->postJson(route('admin.ai.slug'), [
                'text' => 'Ayaklı Vantilatör',
                'entity' => 'products',
            ])
            ->assertOk()
            ->assertJsonPath('slug', 'ayakli-vantilator-2');
    }

    public function test_local_meta_suggestion_works_without_openai(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->postJson(route('admin.ai.meta'), [
                'type' => 'product',
                'use_ai' => false,
                'context' => [
                    'name' => 'KSV-500 Ayaklı Vantilatör',
                    'short_description' => 'Sanayi tipi ayaklı vantilatör, yüksek hava debisi ve güvenli kullanım.',
                ],
            ])
            ->assertOk()
            ->assertJsonStructure(['meta_title', 'meta_description']);
    }

    public function test_generate_requires_api_key(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->postJson(route('admin.ai.generate'), [
                'type' => 'product',
                'field' => 'short_description',
                'context' => ['name' => 'Test'],
            ])
            ->assertStatus(422);
    }

    public function test_ai_settings_store_encrypted_key_and_hide_from_html(): void
    {
        Http::fake();
        $user = User::factory()->superAdmin()->create();
        $secret = 'sk-test-secret-key-xyz';

        $this->actingAs($user)
            ->put(route('admin.integrations.ai.update'), [
                'openai_api_key' => $secret,
                'openai_model' => 'gpt-4o-mini',
            ])
            ->assertRedirect();

        $this->assertSame($secret, app(SettingsRepository::class)->get('integrations', 'openai_api_key'));
        $this->assertTrue(app(OpenAiService::class)->isConfigured());

        $this->actingAs($user)
            ->get(route('admin.integrations.ai.edit'))
            ->assertOk()
            ->assertDontSee($secret, false)
            ->assertSee('Kayıtlı anahtar', false);
    }
}
