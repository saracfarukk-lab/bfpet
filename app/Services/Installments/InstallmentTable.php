<?php

declare(strict_types=1);

namespace App\Services\Installments;

/**
 * Vitrin taksit tablosu. Canlı widget ile aynı kart ailelerini gösterir.
 * 3 taksit peşin fiyatına; 6/9 taksitte kart oranları uygulanır.
 */
class InstallmentTable
{
    public function maxCount(float $price): ?int
    {
        if ($price < (float) config('kosar.installments.min_total')) {
            return null;
        }

        $count = null;

        foreach (config('kosar.installments.tiers') as $tier) {
            if ($price >= (float) $tier['min']) {
                $count = (int) $tier['count'];
            }
        }

        return $count;
    }

    /**
     * @return list<array{count: int, monthly: float, total: float, at_cash_price: bool}>
     */
    public function rows(float $price): array
    {
        $max = $this->maxCount($price);

        if ($max === null) {
            return [];
        }

        $rows = [];

        foreach (config('kosar.installments.tiers') as $tier) {
            $count = (int) $tier['count'];

            if ($price < (float) $tier['min'] || $count > $max) {
                continue;
            }

            $rate = (float) ($tier['rate'] ?? 0);
            $total = round($price * (1 + $rate), 2);

            $rows[$count] = [
                'count' => $count,
                'monthly' => round($total / $count, 2),
                'total' => $total,
                'at_cash_price' => $rate <= 0,
            ];
        }

        ksort($rows);

        return array_values($rows);
    }

    /**
     * @return list<array{name: string, rows: list<array{count: int, monthly: float, total: float, at_cash_price: bool}>}>
     */
    public function bankTables(float $price): array
    {
        $max = $this->maxCount($price);

        if ($max === null) {
            return [];
        }

        $tables = [];

        foreach (config('kosar.installments.banks', []) as $bank) {
            $rows = [];

            foreach ((array) ($bank['rates'] ?? []) as $count => $rate) {
                $count = (int) $count;

                if ($count > $max || $count < 1) {
                    continue;
                }

                $tierMin = $this->tierMinForCount($count);

                if ($tierMin !== null && $price < $tierMin) {
                    continue;
                }

                $total = round($price * (1 + (float) $rate), 2);
                $rows[] = [
                    'count' => $count,
                    'monthly' => round($total / $count, 2),
                    'total' => $total,
                    'at_cash_price' => (float) $rate <= 0,
                ];
            }

            if ($rows === []) {
                continue;
            }

            usort($rows, fn (array $a, array $b): int => $a['count'] <=> $b['count']);

            $tables[] = [
                'name' => (string) $bank['name'],
                'rows' => $rows,
            ];
        }

        return $tables;
    }

    private function tierMinForCount(int $count): ?float
    {
        foreach (config('kosar.installments.tiers') as $tier) {
            if ((int) $tier['count'] === $count) {
                return (float) $tier['min'];
            }
        }

        return null;
    }
}
