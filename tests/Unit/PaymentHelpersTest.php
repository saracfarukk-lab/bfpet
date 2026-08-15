<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Installments\InstallmentTable;
use App\Services\Payments\PaytrHasher;
use Tests\TestCase;

class PaymentHelpersTest extends TestCase
{
    public function test_paytr_callback_hash_matches_the_legacy_formula(): void
    {
        $hash = PaytrHasher::callback('123KOSAR1', 'salt', 'success', '250000', 'key');

        $this->assertTrue(PaytrHasher::callbackIsValid('123KOSAR1', 'salt', 'success', '250000', 'key', $hash));
        $this->assertFalse(PaytrHasher::callbackIsValid('123KOSAR1', 'salt', 'failed', '250000', 'key', $hash));
    }

    public function test_installment_table_follows_legacy_tiers_without_extra_fees(): void
    {
        $table = new InstallmentTable;

        $this->assertSame([], $table->rows(1499));
        $this->assertSame([], $table->rows(1500));

        $three = $table->rows(1501);
        $this->assertCount(1, $three);
        $this->assertSame(3, $three[0]['count']);
        $this->assertEqualsWithDelta(1501.0, $three[0]['total'], 0.001);
        $this->assertEqualsWithDelta(round(1501 / 3, 2), $three[0]['monthly'], 0.001);

        $six = $table->rows(5001);
        $this->assertSame([3, 6, 9], array_column($six, 'count'));
        $this->assertTrue($six[0]['at_cash_price']);
        $this->assertFalse($six[1]['at_cash_price']);
        $this->assertEqualsWithDelta(round(5001 * 1.136, 2), $six[1]['total'], 0.001);

        $banks = $table->bankTables(6422);
        $this->assertNotEmpty($banks);
        $this->assertSame('Axess', $banks[0]['name']);
        $this->assertSame([3, 6, 9], array_column($banks[0]['rows'], 'count'));
    }
}
