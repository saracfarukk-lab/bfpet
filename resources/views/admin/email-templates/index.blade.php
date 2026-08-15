@extends('admin.layouts.app')

@section('title', 'E-posta Şablonları')

@section('content')
    <div class="mb-5 flex justify-end">
        <a href="{{ route('admin.email-templates.create') }}" class="kg-btn-primary">Yeni şablon</a>
    </div>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Ad</th>
                    <th>Anahtar</th>
                    <th>Konu</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($templates as $template)
                    <tr>
                        <td class="font-medium">{{ $template->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $template->key }}</td>
                        <td class="text-sm">{{ $template->subject }}</td>
                        <td>
                            <span class="kg-badge {{ $template->active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                {{ $template->active ? 'Aktif' : 'Pasif' }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.email-templates.edit', $template) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                            ·
                            <a href="{{ route('admin.email-templates.preview', $template) }}" class="text-sm text-ink-500 hover:underline" target="_blank">Önizle</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
