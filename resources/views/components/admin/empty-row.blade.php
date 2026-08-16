@props([
    'title' => 'Kayıt bulunamadı',
    'description' => null,
    'colspan' => 6,
])

<tr>
    <td colspan="{{ $colspan }}">
        <div class="admin-empty py-12">
            <p class="font-medium text-ink-800">{{ $title }}</p>
            @if ($description)
                <p class="mt-1 text-sm text-ink-500">{{ $description }}</p>
            @endif
            @if (! $slot->isEmpty())
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </td>
</tr>
