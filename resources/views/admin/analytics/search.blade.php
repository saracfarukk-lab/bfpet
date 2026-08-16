@extends('admin.layouts.app')
@section('title', 'Arama analitiği')
@section('content')
    <x-admin.page-intro title="Arama analitiği" meta="En çok arananlar ve sıfır sonuçlu sorgular" />

<div class="grid gap-6 xl:grid-cols-2">
    <section class="kg-card overflow-hidden">
        <div class="border-b px-5 py-3 font-semibold">En çok arananlar</div>
        <table class="kg-table">
            <thead><tr><th>Terim</th><th>Hit</th><th>Ort. sonuç</th></tr></thead>
            <tbody>
            @forelse ($terms as $row)
                <tr>
                    <td>{{ $row->term }}</td>
                    <td>{{ $row->hits }}</td>
                    <td>{{ number_format((float) $row->avg_results, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center text-ink-500">Kayıt yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="kg-card overflow-hidden">
        <div class="border-b px-5 py-3 font-semibold">Son aramalar</div>
        <ul class="divide-y">
            @foreach ($recent as $log)
                <li class="flex justify-between px-5 py-2 text-sm">
                    <span>{{ $log->term }}</span>
                    <span class="text-ink-500">{{ $log->results_count }} · {{ $log->created_at?->diffForHumans() }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
