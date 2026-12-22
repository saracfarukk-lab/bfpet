<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Mail\DealerApprovedMail;
use App\Models\Customer;
use App\Models\IntegrationLog;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Mail;

/**
 * Onaylanan bayiye bilgilendirme e-postasi. Canli gonderim bildirim
 * sigortasi (LiveWriteGuard) kapaliyken dry-run olarak loglanir.
 */
class DealerApprovalNotifier
{
    public function __construct(private readonly LiveWriteGuard $guard) {}

    public function approved(Customer $customer): void
    {
        if ($customer->contactEmail() === null) {
            return;
        }

        $mail = new DealerApprovedMail(
            customerName: $customer->fullName(),
            companyName: $customer->company_name,
            loginUrl: route('account.login'),
        );

        $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.dealer-approved',
            function () use ($customer, $mail): bool {
                Mail::to($customer->email)->send($mail);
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
            'action' => 'dealer.approved',
            'message' => $wasDryRun
                ? 'Bayi onay e-postası dry-run'
                : 'Bayi onay e-postası gönderildi',
            'context' => ['email' => $customer->email],
            'subject_type' => $customer->getMorphClass(),
            'subject_id' => $customer->id,
            'was_dry_run' => $wasDryRun,
        ]);
    }
}
