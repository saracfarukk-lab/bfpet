<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Safety\LiveWriteBlockedException;
use App\Support\Safety\LiveWriteGuard;
use Tests\TestCase;

class LiveWriteGuardTest extends TestCase
{
    protected bool $seed = false;

    private function guard(): LiveWriteGuard
    {
        return new LiveWriteGuard;
    }

    public function test_all_channels_are_closed_by_default(): void
    {
        foreach (LiveWriteGuard::channels() as $channel) {
            $this->assertFalse(
                $this->guard()->allows($channel),
                "[{$channel}] kanalı varsayılan olarak kapalı olmalı.",
            );
        }
    }

    public function test_channel_stays_closed_when_master_switch_is_off(): void
    {
        config([
            'kosar.safety.allow_live_writes' => false,
            'kosar.safety.channels.payment' => true,
        ]);

        $this->assertFalse($this->guard()->allows(LiveWriteGuard::CHANNEL_PAYMENT));
    }

    public function test_channel_stays_closed_when_channel_switch_is_off(): void
    {
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.payment' => false,
        ]);

        $this->assertFalse($this->guard()->allows(LiveWriteGuard::CHANNEL_PAYMENT));
    }

    public function test_channel_opens_only_when_both_switches_are_on(): void
    {
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.marketplace' => true,
        ]);

        $this->assertTrue($this->guard()->allows(LiveWriteGuard::CHANNEL_MARKETPLACE));
        $this->assertFalse($this->guard()->allows(LiveWriteGuard::CHANNEL_PAYMENT));
    }

    public function test_ensure_throws_when_channel_is_closed(): void
    {
        $this->expectException(LiveWriteBlockedException::class);

        $this->guard()->ensure(LiveWriteGuard::CHANNEL_COMMON_PANEL, 'sendOrder');
    }

    public function test_run_falls_back_to_dry_run_when_channel_is_closed(): void
    {
        $liveCalled = false;

        $result = $this->guard()->run(
            LiveWriteGuard::CHANNEL_MARKETPLACE,
            'pushProduct',
            function () use (&$liveCalled): string {
                $liveCalled = true;

                return 'live';
            },
            fn (): string => 'dry-run',
        );

        $this->assertSame('dry-run', $result);
        $this->assertFalse($liveCalled, 'Kanal kapalıyken gerçek istek çalıştırılmamalı.');
    }

    public function test_run_executes_live_callback_when_channel_is_open(): void
    {
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.notifications' => true,
        ]);

        $result = $this->guard()->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'sendTelegram',
            fn (): string => 'live',
            fn (): string => 'dry-run',
        );

        $this->assertSame('live', $result);
    }
}
