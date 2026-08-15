@extends('admin.layouts.app')

@section('title', 'Pazaryeri senkron logları')

@section('content')
    @include('admin.marketplace._nav')

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="channel" class="kg-field">
            <option value="">Tüm kanallar</option>
            @foreach ($marketplaces as $marketplace)
                <option value="{{ $marketplace->value }}" @selected(request('channel') === $marketplace->value)>{{ $marketplace->label() }}</option>
            @endforeach
        </select>
        <select name="level" class="kg-field">
            <option value="">Tüm seviyeler</option>
            <option value="info" @selected(request('level') === 'info')>info</option>
            <option value="warning" @selected(request('level') === 'warning')>warning</option>
            <option value="error" @selected(request('level') === 'error')>error</option>
        </select>
        <button class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Zaman</th>
                    <th>Kanal</th>
                    <th>Seviye</th>
                    <th>Aksiyon</th>
                    <th>Mesaj</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-xs text-ink-500">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="font-mono text-xs">{{ $log->channel }}</td>
                        <td><span class="kg-badge {{ $log->badgeClasses() }}">{{ $log->level }}</span></td>
                        <td class="font-mono text-xs">{{ $log->action }}</td>
                        <td class="text-sm">
                            {{ $log->message }}
                            @if ($log->was_dry_run)
                                <span class="ml-1 text-xs text-amber-700">(dry-run)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Log yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
