<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        EmailTemplate::ensureDefaults();

        return view('admin.email-templates.index', [
            'templates' => EmailTemplate::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.email-templates.edit', [
            'template' => new EmailTemplate([
                'active' => true,
                'body' => "Merhaba {{customer_name}},\n\n",
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:email_templates,key'],
            'name' => ['required', 'string', 'max:160'],
            'subject' => ['required', 'string', 'max:255'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'button_label' => ['nullable', 'string', 'max:120'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'footer_note' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $template = EmailTemplate::query()->create([
            ...$data,
            'active' => $request->boolean('active', true),
        ]);

        $this->logger->log('email_template.created', "Şablon oluşturuldu: {$template->key}", $template);

        return redirect()
            ->route('admin.email-templates.edit', $template)
            ->with('status', 'Şablon oluşturuldu.');
    }

    public function edit(EmailTemplate $emailTemplate): View
    {
        return view('admin.email-templates.edit', [
            'template' => $emailTemplate,
        ]);
    }

    public function update(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'subject' => ['required', 'string', 'max:255'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'button_label' => ['nullable', 'string', 'max:120'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'footer_note' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $emailTemplate->update([
            ...$data,
            'active' => $request->boolean('active'),
        ]);

        $this->logger->log('email_template.updated', "Şablon güncellendi: {$emailTemplate->key}", $emailTemplate);

        return back()->with('status', 'E-posta şablonu kaydedildi.');
    }

    public function preview(EmailTemplate $emailTemplate): View
    {
        $params = [
            'customer_name' => 'Örnek Müşteri',
            'order_number' => 'KG-10001',
            'total' => '1.250,00 ₺',
            'status' => 'Hazırlanıyor',
            'campaign_title' => $emailTemplate->name,
        ];

        return view('admin.email-templates.preview', [
            'template' => $emailTemplate,
            'subject' => $emailTemplate->render('subject', $params),
            'title' => $emailTemplate->render('title', $params),
            'body' => $emailTemplate->render('body', $params),
            'footer' => $emailTemplate->render('footer_note', $params),
        ]);
    }
}
