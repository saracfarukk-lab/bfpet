@props(['address' => []])

@php
    $address = is_array($address) ? $address : [];
    $name = trim(($address['first_name'] ?? '').' '.($address['last_name'] ?? ''));
    $line = collect([
        $address['address_line_1'] ?? null,
        $address['address_line_2'] ?? null,
        trim(($address['district'] ?? '').' '.($address['city'] ?? '')),
        $address['postcode'] ?? null,
    ])->filter(fn ($value) => filled($value) && trim((string) $value) !== '')->implode(', ');
@endphp

@if ($name !== '' || $line !== '')
    <address class="not-italic text-sm leading-6 text-gray-600">
        @if ($name !== '')
            <span class="block font-medium text-gray-950">{{ $name }}</span>
        @endif
        @if (! empty($address['company']))
            <span class="block">{{ $address['company'] }}</span>
        @endif
        @if ($line !== '')
            <span class="block">{{ $line }}</span>
        @endif
        @if (! empty($address['phone']))
            <span class="block">{{ $address['phone'] }}</span>
        @endif
        @if (! empty($address['email']))
            <span class="block">{{ $address['email'] }}</span>
        @endif
    </address>
@endif
