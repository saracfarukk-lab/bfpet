<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Mail\PasswordResetMail;
use App\Models\Customer;
use App\Models\IntegrationLog;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Mail;

class PasswordResetNotifier
{
    public function __construct(private readonly LiveWriteGuard $guard) {}

    public function send(Customer $customer, string $token): void
    {
        $url = url('/hesabim/parola/sifirla/'.$token).'?email='.rawurlencode($customer->email);

        $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.password-reset',
            function () use ($customer, $url): bool {
                Mail::to($customer->email)->send(new PasswordResetMail($url));
                $this->log($customer, wasDryRun: false);

                return true;
            },
            function () use ($customer): bool {
                $this->log($customer, wasDryRun: true);

                return true;
            },
            ['customer_id' => $customer->id],
        );
    }

    private function log(Customer $customer, bool $wasDryRun): void
    {
        IntegrationLog::query()->create([
            'channel' => 'mail',
            'level' => 'info',
            'action' => 'password.reset',
            'message' => $wasDryRun
                ? 'Parola sıfırlama e-postası dry-run'
                : 'Parola sıfırlama e-postası gönderildi',
            'context' => ['email' => $customer->email],
            'subject_type' => $customer->getMorphClass(),
            'subject_id' => $customer->id,
            'was_dry_run' => $wasDryRun,
        ]);
    }
}
