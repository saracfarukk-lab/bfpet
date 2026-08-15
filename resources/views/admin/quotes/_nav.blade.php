<div class="mb-5 flex gap-2 text-sm">
    <a href="{{ route('admin.quotes.index') }}" @class(['rounded-lg px-3 py-1.5', 'bg-ink-900 text-white' => request()->routeIs('admin.quotes.index', 'admin.quotes.show'), 'bg-ink-100 text-ink-700' => ! request()->routeIs('admin.quotes.index', 'admin.quotes.show')])>Teklifler</a>
    <a href="{{ route('admin.contact-messages.index') }}" @class(['rounded-lg px-3 py-1.5', 'bg-ink-900 text-white' => request()->routeIs('admin.contact-messages.*', 'admin.quotes.inquiries*'), 'bg-ink-100 text-ink-700' => ! request()->routeIs('admin.contact-messages.*', 'admin.quotes.inquiries*')])>İletişim mesajları</a>
</div>
