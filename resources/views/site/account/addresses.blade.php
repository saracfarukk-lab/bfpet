@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Adreslerim</h1>
        @include('site.account._nav')

        <div class="grid gap-6 lg:grid-cols-2">
            @forelse ($addresses as $address)
                <div class="rounded-theme-base border border-gray-100 p-5 text-sm">
                    <p class="font-medium">
                        {{ $address->type === 'billing' ? 'Fatura' : 'Teslimat' }}
                        @if ($address->label) · {{ $address->label }} @endif
                        @if ($address->is_default) · varsayılan @endif
                    </p>
                    <div class="mt-2">
                        @include('site.partials.address', ['address' => $address->toSnapshot()])
                    </div>
                    <details class="mt-4">
                        <summary class="cursor-pointer text-gray-700 hover:underline">Düzenle</summary>
                        <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <select name="type" class="sf-field">
                                <option value="shipping" @selected($address->type === 'shipping')>Teslimat</option>
                                <option value="billing" @selected($address->type === 'billing')>Fatura</option>
                            </select>
                            <input name="label" value="{{ $address->label }}" class="sf-field" placeholder="Etiket (ev, iş)">
                            <input name="first_name" value="{{ $address->first_name }}" class="sf-field" required>
                            <input name="last_name" value="{{ $address->last_name }}" class="sf-field" required>
                            <input name="address_line_1" value="{{ $address->address_line_1 }}" class="sf-field sm:col-span-2" required>
                            <select name="city" class="sf-field" required>
                                @foreach ($cities as $city)
                                    <option value="{{ $city }}" @selected($address->city === $city)>{{ $city }}</option>
                                @endforeach
                            </select>
                            <input name="district" value="{{ $address->district }}" class="sf-field" placeholder="İlçe">
                            <input name="phone" value="{{ $address->phone }}" class="sf-field" placeholder="Telefon">
                            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                                <input type="checkbox" name="is_default" value="1" @checked($address->is_default)> Varsayılan yap
                            </label>
                            <button type="submit" class="sf-btn-secondary sm:col-span-2">Güncelle</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:underline">Sil</button>
                    </form>
                </div>
            @empty
                <p class="col-span-full text-sm text-gray-500">Kayıtlı adresiniz yok.</p>
            @endforelse
        </div>

        <h2 class="mt-10 text-lg font-medium">Yeni adres</h2>
        <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-4 grid max-w-2xl gap-4 sm:grid-cols-2">
            @csrf
            <select name="type" class="sf-field">
                <option value="shipping">Teslimat</option>
                <option value="billing">Fatura</option>
            </select>
            <input name="label" class="sf-field" placeholder="Etiket (ev, iş)">
            <input name="first_name" class="sf-field" placeholder="Ad" required>
            <input name="last_name" class="sf-field" placeholder="Soyad" required>
            <input name="address_line_1" class="sf-field sm:col-span-2" placeholder="Adres" required>
            <select name="city" class="sf-field" required>
                <option value="">İl</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}">{{ $city }}</option>
                @endforeach
            </select>
            <input name="district" class="sf-field" placeholder="İlçe">
            <input name="phone" class="sf-field" placeholder="Telefon">
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" name="is_default" value="1"> Varsayılan yap
            </label>
            <button type="submit" class="sf-btn-primary sm:col-span-2">Kaydet</button>
        </form>
    </div>
@endsection
