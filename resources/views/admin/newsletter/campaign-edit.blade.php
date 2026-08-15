@extends('admin.layouts.app')

@section('title', 'Kampanya · '.$campaign->title)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">{{ $campaign->title }}</h2>
            <p class="text-sm text-ink-500">Durum: {{ $campaign->status }}
                @if ($campaign->sent_count) · {{ $campaign->sent_count }} alıcı @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.newsletter.campaigns.preview', $campaign) }}" target="_blank" class="kg-btn-secondary text-xs">Önizle</a>
            <a href="{{ route('admin.newsletter.index') }}" class="kg-btn-secondary text-xs">Listeye dön</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.newsletter.campaigns.update', $campaign) }}" class="kg-card space-y-4 p-5 lg:col-span-2">
            @csrf
            @method('PUT')

            <div>
                <label class="kg-label">Başlık</label>
                <input name="title" value="{{ old('title', $campaign->title) }}" class="kg-field" required @disabled($campaign->status === 'sent')>
            </div>
            <div>
                <label class="kg-label">Konu</label>
                <input name="subject" value="{{ old('subject', $campaign->subject) }}" class="kg-field" required @disabled($campaign->status === 'sent')>
            </div>
            <div>
                <label class="kg-label">Şablon (opsiyonel)</label>
                <select name="email_template_id" class="kg-field" @disabled($campaign->status === 'sent')>
                    <option value="">—</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}" @selected((int) old('email_template_id', $campaign->email_template_id) === $template->id)>
                            {{ $template->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">İçerik</label>
                <textarea name="body" rows="12" class="kg-field" required @disabled($campaign->status === 'sent')>{{ old('body', $campaign->body) }}</textarea>
            </div>

            @if ($campaign->status !== 'sent')
                <button class="kg-btn-primary">Kaydet</button>
            @endif
        </form>

        <div class="space-y-4">
            <section class="kg-card space-y-3 p-5">
                <h3 class="font-medium">Test gönder</h3>
                <form method="POST" action="{{ route('admin.newsletter.campaigns.test', $campaign) }}" class="space-y-3">
                    @csrf
                    <input type="email" name="test_email" value="{{ old('test_email', auth()->user()?->email) }}" class="kg-field" placeholder="test@ornek.com" required>
                    <button class="kg-btn-secondary w-full">Test e-postası</button>
                </form>
            </section>

            @if ($campaign->status !== 'sent')
                <form method="POST" action="{{ route('admin.newsletter.campaigns.send', $campaign) }}" data-confirm="Aktif abonelere gönderilsin mi?">
                    @csrf
                    <button class="kg-btn-primary w-full">Kampanyayı gönder</button>
                </form>
            @endif
        </div>
    </div>
@endsection
