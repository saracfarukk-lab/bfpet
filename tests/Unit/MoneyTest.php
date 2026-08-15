<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Storefront\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    protected bool $seed = false;

    public function test_it_formats_try_amounts_for_the_storefront(): void
    {
        $this->assertSame('1.501,00 ₺', Money::format(1501));
        $this->assertSame('5.001,50 ₺', Money::format(5001.5));
        $this->assertSame('', Money::format(null));
    }
}
