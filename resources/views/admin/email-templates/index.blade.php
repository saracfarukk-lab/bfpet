@extends('admin.layouts.app')

@section('title', 'E-posta Şablonları')

@section('content')
    <x-admin.page-intro title="E-posta şablonları" :meta="$templates->count().' şablon'" />

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.email-templates.create') }}" class="kg-btn-primary">Yeni şablon</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$templates->count().' şablon'">
        <table class="kg-table kg-table-dense">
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
                @forelse ($templates as $template)
                    <tr>
                        <td class="font-medium">{{ $template->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $template->key }}</td>
                        <td class="text-sm">{{ $template->subject }}</td>
                        <td>
                            <span class="kg-badge {{ $template->active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                {{ $template->active ? 'Aktif' : 'Pasif' }}
                            </span>
                        </td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.email-templates.edit', $template) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <a href="{{ route('admin.email-templates.preview', $template) }}" class="kg-btn-ghost px-2 py-1 text-xs" target="_blank" rel="noopener">Önizle</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Şablon yok" description="İlk e-posta şablonunu oluşturun.">
                        <a href="{{ route('admin.email-templates.create') }}" class="kg-btn-primary">Yeni şablon</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
