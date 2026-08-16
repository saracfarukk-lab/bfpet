@extends('admin.layouts.app')

@section('title', 'Bülten')

@section('content')
    <x-admin.page-intro title="Bülten" meta="Aboneler ve kampanya gönderimleri" />

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="kg-card overflow-hidden">
            <div class="admin-card-head mb-0 border-b border-ink-100 px-4 py-3 sm:px-5">
                <h2 class="admin-card-title">Aboneler</h2>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table kg-table-dense">
                    <thead>
                        <tr>
                            <th>E-posta</th>
                            <th>Durum</th>
                            <th class="text-right">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscribers as $subscriber)
                            <tr>
                                <td>{{ $subscriber->email }}</td>
                                <td>
                                    <span class="kg-badge {{ $subscriber->active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                        {{ $subscriber->active ? 'Aktif' : 'Pasif' }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex gap-2">
                                        <form method="POST" action="{{ route('admin.newsletter.toggle', $subscriber) }}">
                                            @csrf
                                            <button class="kg-btn-secondary text-xs">{{ $subscriber->active ? 'Pasife al' : 'Aktifleştir' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.newsletter.destroy', $subscriber) }}" data-confirm="Abone silinsin mi?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="kg-btn-danger text-xs">Sil</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-ink-500">Abone yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $subscribers->links() }}</div>
        </section>

        <div class="space-y-6">
            <section class="kg-card space-y-4 p-5">
                <h2 class="font-semibold">Yeni kampanya</h2>
                <form method="POST" action="{{ route('admin.newsletter.campaigns.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="kg-label">Başlık</label>
                        <input name="title" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">Konu</label>
                        <input name="subject" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">Şablon (opsiyonel)</label>
                        <select name="email_template_id" class="kg-field">
                            <option value="">—</option>
                            @foreach ($templates as $template)
                                <option value="{{ $template->id }}">{{ $template->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="kg-label">İçerik</label>
                        <textarea name="body" rows="6" class="kg-field" required></textarea>
                    </div>
                    <button class="kg-btn-primary">Taslak oluştur</button>
                </form>
            </section>

            <section class="kg-card overflow-hidden">
                <div class="border-b border-ink-100 px-5 py-4">
                    <h2 class="font-semibold">Kampanyalar</h2>
                </div>
                <ul class="divide-y divide-ink-100">
                    @forelse ($campaigns as $campaign)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div>
                                <p class="font-medium">{{ $campaign->title }}</p>
                                <p class="text-xs text-ink-500">{{ $campaign->subject }} · {{ $campaign->status }}
                                    @if ($campaign->sent_count) · {{ $campaign->sent_count }} alıcı @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('admin.newsletter.campaigns.edit', $campaign) }}" class="kg-btn-secondary text-xs">Düzenle</a>
                                <a href="{{ route('admin.newsletter.campaigns.preview', $campaign) }}" target="_blank" class="kg-btn-secondary text-xs">Önizle</a>
                                @if ($campaign->status !== 'sent')
                                    <form method="POST" action="{{ route('admin.newsletter.campaigns.send', $campaign) }}" data-confirm="Aktif abonelere gönderilsin mi?">
                                        @csrf
                                        <button class="kg-btn-primary text-xs">Gönder</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.newsletter.campaigns.destroy', $campaign) }}" data-confirm="Kampanya silinsin mi?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="kg-btn-danger text-xs">Sil</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-ink-500">Kampanya yok.</li>
                    @endforelse
                </ul>
                <div class="p-4">{{ $campaigns->links() }}</div>
            </section>
        </div>
    </div>
@endsection
