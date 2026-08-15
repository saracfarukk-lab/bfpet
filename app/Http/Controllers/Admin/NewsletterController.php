<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\NewsletterSubscriber;
use App\Support\Audit\ActivityLogger;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        EmailTemplate::ensureDefaults();

        return view('admin.newsletter.index', [
            'subscribers' => NewsletterSubscriber::query()->latest('id')->paginate(50),
            'campaigns' => EmailCampaign::query()->latest('id')->paginate(15, ['*'], 'campaign_page'),
            'templates' => EmailTemplate::query()->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function toggle(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->update(['active' => ! $subscriber->active]);

        return back()->with('status', $subscriber->active ? 'Abone aktifleştirildi.' : 'Abone pasife alındı.');
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('status', 'Abone silindi.');
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'email_template_id' => ['nullable', 'integer', 'exists:email_templates,id'],
        ]);

        $campaign = EmailCampaign::query()->create([
            ...$data,
            'user_id' => $request->user()?->id,
            'status' => 'draft',
        ]);

        $this->logger->log('newsletter.campaign.created', "Kampanya taslağı: {$campaign->title}", $campaign);

        return back()->with('status', 'Kampanya taslağı oluşturuldu.');
    }

    public function editCampaign(EmailCampaign $campaign): View
    {
        return view('admin.newsletter.campaign-edit', [
            'campaign' => $campaign,
            'templates' => EmailTemplate::query()->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateCampaign(Request $request, EmailCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'sent') {
            return back()->withErrors(['campaign' => 'Gönderilmiş kampanyalar düzenlenemez.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'email_template_id' => ['nullable', 'integer', 'exists:email_templates,id'],
        ]);

        $campaign->update($data);

        return redirect()
            ->route('admin.newsletter.campaigns.edit', $campaign)
            ->with('status', 'Kampanya güncellendi.');
    }

    public function previewCampaign(EmailCampaign $campaign): View
    {
        return view('mail.campaign', ['campaign' => $campaign]);
    }

    public function testCampaign(Request $request, EmailCampaign $campaign, LiveWriteGuard $guard): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:190'],
        ]);

        $guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.campaign_test',
            function () use ($data, $campaign): bool {
                Mail::to($data['test_email'])->send(new CampaignMail($campaign));

                return true;
            },
            fn (): bool => true,
            ['campaign' => $campaign->id],
        );

        return back()->with('status', 'Test e-postası işlendi.');
    }

    public function sendCampaign(EmailCampaign $campaign, LiveWriteGuard $guard): RedirectResponse
    {
        if ($campaign->status === 'sent') {
            return back()->withErrors(['campaign' => 'Bu kampanya daha önce gönderilmiş.']);
        }

        $subscribers = NewsletterSubscriber::query()->where('active', true)->pluck('email');

        if ($subscribers->isEmpty()) {
            return back()->withErrors(['campaign' => 'Aktif abone yok.']);
        }

        $sent = 0;

        foreach ($subscribers as $email) {
            $guard->run(
                LiveWriteGuard::CHANNEL_NOTIFICATIONS,
                'mail.campaign',
                function () use ($email, $campaign, &$sent): int {
                    Mail::to($email)->send(new CampaignMail($campaign));
                    $sent++;

                    return 1;
                },
                function () use (&$sent): int {
                    $sent++;

                    return 1;
                },
                ['campaign' => $campaign->id, 'email' => $email],
            );
        }

        $campaign->update([
            'status' => 'sent',
            'sent_count' => $sent,
            'sent_at' => now(),
        ]);

        $this->logger->log('newsletter.campaign.sent', "Kampanya gönderildi: {$campaign->title} ({$sent})", $campaign);

        return back()->with('status', "Kampanya işlendi ({$sent} alıcı). Canlı bildirim kapalıysa dry-run uygulanır.");
    }

    public function destroyCampaign(EmailCampaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return back()->with('status', 'Kampanya silindi.');
    }
}
