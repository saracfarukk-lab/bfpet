<?php

declare(strict_types=1);

namespace App\Support\Safety;

use Illuminate\Support\Facades\Log;

/**
 * Dis dunyaya yapilan gercek yazma isteklerini tek noktadan kontrol eder.
 *
 * Odeme saglayicilari, pazaryerleri, Ortak Panel ve bildirim kanallari bu
 * sinifa sormadan istek atmaz. Iki asamali sigorta vardir: ana anahtar
 * (allow_live_writes) ve kanal anahtari. Ikisi birden acik degilse istek
 * gerceklesmez, yerine denetlenebilir bir "dry run" kaydi olusur.
 */
class LiveWriteGuard
{
    public const CHANNEL_PAYMENT = 'payment';

    public const CHANNEL_MARKETPLACE = 'marketplace';

    public const CHANNEL_COMMON_PANEL = 'common_panel';

    public const CHANNEL_NOTIFICATIONS = 'notifications';

    public const CHANNEL_SHIPPING = 'shipping';

    /**
     * @return list<string>
     */
    public static function channels(): array
    {
        return [
            self::CHANNEL_PAYMENT,
            self::CHANNEL_MARKETPLACE,
            self::CHANNEL_COMMON_PANEL,
            self::CHANNEL_NOTIFICATIONS,
            self::CHANNEL_SHIPPING,
        ];
    }

    public static function envKeyFor(string $channel): string
    {
        return match ($channel) {
            self::CHANNEL_PAYMENT => 'KOSAR_ALLOW_PAYMENT_LIVE',
            self::CHANNEL_MARKETPLACE => 'KOSAR_ALLOW_MARKETPLACE_LIVE',
            self::CHANNEL_COMMON_PANEL => 'KOSAR_ALLOW_COMMON_PANEL_LIVE',
            self::CHANNEL_NOTIFICATIONS => 'KOSAR_ALLOW_NOTIFICATIONS_LIVE',
            self::CHANNEL_SHIPPING => 'KOSAR_ALLOW_SHIPPING_LIVE',
            default => 'KOSAR_ALLOW_LIVE_WRITES',
        };
    }

    public function masterSwitchEnabled(): bool
    {
        return (bool) config('kosar.safety.allow_live_writes', false);
    }

    public function allows(string $channel): bool
    {
        return $this->masterSwitchEnabled()
            && (bool) config("kosar.safety.channels.{$channel}", false);
    }

    /**
     * Kanal kapaliysa istisna firlatir. Gercek istek atmadan hemen once cagrilir.
     */
    public function ensure(string $channel, string $operation): void
    {
        if (! $this->allows($channel)) {
            throw new LiveWriteBlockedException($channel, $operation);
        }
    }

    /**
     * Kanal aciksa $live calistirilir, degilse istek loglanip $dryRun donulur.
     *
     * @template TValue
     *
     * @param  callable():TValue  $live
     * @param  callable():TValue  $dryRun
     * @param  array<string, mixed>  $context
     * @return TValue
     */
    public function run(string $channel, string $operation, callable $live, callable $dryRun, array $context = []): mixed
    {
        if ($this->allows($channel)) {
            return $live();
        }

        Log::channel('safety')->info('Canli yazma atlandi (dry run)', [
            'channel' => $channel,
            'operation' => $operation,
            'env_key' => self::envKeyFor($channel),
            'context' => $context,
        ]);

        return $dryRun();
    }

    /**
     * @return array<string, bool>
     */
    public function status(): array
    {
        $status = ['allow_live_writes' => $this->masterSwitchEnabled()];

        foreach (self::channels() as $channel) {
            $status[$channel] = $this->allows($channel);
        }

        return $status;
    }
}
