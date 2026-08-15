@php
    /** @var \Illuminate\Support\Collection|\App\Models\ProductCategory[] $crumbs */
@endphp
<nav aria-label="Sayfa yolu" class="text-sm text-gray-500">
    <ol class="flex flex-wrap items-center gap-2">
        <li><a href="/" class="hover:text-gray-900">Ana sayfa</a></li>
        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                <span aria-hidden="true">/</span>
                @if ($loop->last)
                    <span class="text-gray-900">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] }}" class="hover:text-gray-900">{{ $item['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
