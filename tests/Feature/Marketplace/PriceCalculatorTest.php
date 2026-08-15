<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Services\Marketplace\PriceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_percent_markup_and_trendyol_round_to_nine(): void
    {
        $product = Product::factory()->priced(5733.93)->create();
        $account = $this->account(Marketplace::Trendyol, markup: 12);

        $price = app(PriceCalculator::class)->salePrice($product, $account);

        $this->assertSame(6429.0, $price);
    }

    public function test_product_markup_overrides_account_markup(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $account = $this->account(Marketplace::Hepsiburada, markup: 12);
        $map = MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Hepsiburada,
            'price_markup' => 5,
            'price_markup_type' => 'percent',
        ]);

        $this->assertSame(1050.0, app(PriceCalculator::class)->salePrice($product, $account, $map));
    }

    public function test_fixed_markup_adds_the_amount(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $account = $this->account(Marketplace::N11, markup: 50, type: 'fixed');

        $this->assertSame(1050.0, app(PriceCalculator::class)->salePrice($product, $account));
    }

    public function test_include_tax_uses_normalized_trendyol_vat(): void
    {
        $product = Product::factory()->priced(1000)->create(['tax_rate' => 8]);
        $account = $this->account(Marketplace::Trendyol, markup: 0);
        $account->forceFill(['include_tax' => true, 'vat_rate' => 8])->save();

        // 1000 * 1.10 (8→10) = 1100 → …9 = 1109
        $this->assertSame(1109.0, app(PriceCalculator::class)->salePrice($product, $account));
        $this->assertSame(10, Marketplace::Trendyol->normalizeVatRate(8));
        $this->assertSame(20, Marketplace::Trendyol->normalizeVatRate(18));
    }

    public function test_hepsiburada_does_not_round_to_nine(): void
    {
        $product = Product::factory()->priced(5733.93)->create();
        $account = $this->account(Marketplace::Hepsiburada, markup: 12);

        $this->assertSame(6422.0, app(PriceCalculator::class)->salePrice($product, $account));
    }

    private function account(Marketplace $marketplace, float $markup, string $type = 'percent'): MarketplaceAccount
    {
        return MarketplaceAccount::query()->create([
            'marketplace' => $marketplace,
            'label' => $marketplace->label(),
            'price_markup' => $markup,
            'price_markup_type' => $type,
        ]);
    }
}
