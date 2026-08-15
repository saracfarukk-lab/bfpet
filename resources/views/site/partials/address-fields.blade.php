@php
    /** @var string $prefix */
    /** @var array<string, mixed> $values */
    $values = $values ?? [];
    $requireEmail = $requireEmail ?? true;
@endphp

<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm">Ad</label>
        <input name="{{ $prefix }}[first_name]" value="{{ $values['first_name'] ?? '' }}" class="sf-field" required>
    </div>
    <div>
        <label class="mb-1 block text-sm">Soyad</label>
        <input name="{{ $prefix }}[last_name]" value="{{ $values['last_name'] ?? '' }}" class="sf-field" required>
    </div>
    @if ($requireEmail)
        <div class="sm:col-span-2">
            <label class="mb-1 block text-sm">E-posta</label>
            <input type="email" name="{{ $prefix }}[email]" value="{{ $values['email'] ?? '' }}" class="sf-field" required>
        </div>
    @endif
    <div>
        <label class="mb-1 block text-sm">Telefon</label>
        <input name="{{ $prefix }}[phone]" value="{{ $values['phone'] ?? '' }}" class="sf-field" required>
    </div>
    <div>
        <label class="mb-1 block text-sm">İl</label>
        <select name="{{ $prefix }}[city]" class="sf-field" required>
            <option value="">Seçin</option>
            @foreach ($cities as $city)
                <option value="{{ $city }}" @selected(($values['city'] ?? '') === $city)>{{ $city }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm">İlçe</label>
        <input name="{{ $prefix }}[district]" value="{{ $values['district'] ?? '' }}" class="sf-field">
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1 block text-sm">Adres</label>
        <input name="{{ $prefix }}[address_line_1]" value="{{ $values['address_line_1'] ?? '' }}" class="sf-field" required>
    </div>
    <input type="hidden" name="{{ $prefix }}[country]" value="TR">
</div>
