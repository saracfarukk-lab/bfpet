<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Admin\ProductSeoScore;
use Tests\TestCase;

class ProductSeoScoreTest extends TestCase
{
    protected bool $seed = false;

    public function test_empty_product_scores_low_with_missing_checks(): void
    {
        $result = ProductSeoScore::analyze(null, []);

        $this->assertSame('Zayıf', $result['grade']);
        $this->assertSame('bad', $result['tone']);
        $this->assertLessThan(40, $result['score']);

        $missing = collect($result['checks'])->where('ok', false)->pluck('id')->all();
        $this->assertContains('title', $missing);
        $this->assertContains('description', $missing);
        $this->assertContains('focus', $missing);
        $this->assertContains('image', $missing);
    }

    public function test_complete_input_scores_high(): void
    {
        $result = ProductSeoScore::analyze(null, [
            'name' => 'Endüstriyel Panel Radyatör 600x1000',
            'sku' => 'PR-600-1000',
            'barcode' => '8690000000001',
            'short_description' => 'Yüksek verimli panel radyatör, konut ve ofis ısıtma sistemleri için ideal çözüm.',
            'description' => str_repeat('Panel radyatör ısıtma performansı yüksek ve dayanıklı malzemeden üretilmiştir. ', 12),
            'featured_media_id' => 12,
            'categories' => [3],
            'seo' => [
                'title' => 'Panel radyatör 600x1000 | Koşar Grup',
                'description' => 'Panel radyatör 600x1000 modeliyle verimli ısıtma. Stoktan hızlı kargo, montaja hazır ürün seçenekleri.',
                'focus_keyword' => 'panel radyatör',
                'is_indexable' => true,
            ],
        ]);

        $this->assertGreaterThanOrEqual(85, $result['score']);
        $this->assertSame('İyi', $result['grade']);
        $this->assertTrue(collect($result['checks'])->every(fn (array $c) => $c['ok']));
    }

    public function test_noindex_adds_warning_check_without_weight(): void
    {
        $result = ProductSeoScore::analyze(null, [
            'name' => 'Kısa ürün adı burada yeterli uzunlukta',
            'seo' => [
                'title' => 'Kısa ürün adı burada yeterli uzunlukta SEO',
                'description' => str_repeat('a', 80),
                'focus_keyword' => 'kısa ürün',
                'is_indexable' => false,
            ],
        ]);

        $index = collect($result['checks'])->firstWhere('id', 'indexable');
        $this->assertNotNull($index);
        $this->assertFalse($index['ok']);
        $this->assertSame(0, $index['weight']);
    }
}
