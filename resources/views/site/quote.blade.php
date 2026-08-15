@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-2xl py-10">
        <h1 class="text-3xl font-medium text-gray-950">Toplu alım teklifi</h1>
        <p class="mt-2 text-gray-600">
            @if ($product)
                {{ $product->name }} için en az {{ $minQuantity }} adetlik teklif talebi oluşturun.
            @else
                En az {{ $minQuantity }} adetlik alımlar için fiyat teklifi alın.
            @endif
        </p>

        <form method="post" action="{{ route('quotes.store') }}" class="mt-8 space-y-4">
            @csrf
            @if ($product)
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <p class="rounded-theme-base bg-gray-50 px-4 py-3 text-sm">Ürün: <strong>{{ $product->name }}</strong></p>
            @endif

            <div>
                <label for="quantity" class="mb-1.5 block text-sm font-medium">Adet</label>
                <input id="quantity" name="quantity" type="number" min="{{ $minQuantity }}" value="{{ old('quantity', $minQuantity) }}" class="sf-field" required>
                @error('quantity')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium">Ad soyad</label>
                <input id="name" name="name" value="{{ old('name') }}" class="sf-field" required>
                @error('name')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="company" class="mb-1.5 block text-sm font-medium">Firma</label>
                <input id="company" name="company" value="{{ old('company') }}" class="sf-field">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-medium">Telefon</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" class="sf-field" required>
                    @error('phone')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium">E-posta</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="sf-field" required>
                    @error('email')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="city" class="mb-1.5 block text-sm font-medium">Şehir</label>
                    <input id="city" name="city" value="{{ old('city') }}" class="sf-field">
                </div>
                <div>
                    <label for="sector" class="mb-1.5 block text-sm font-medium">Sektör</label>
                    <input id="sector" name="sector" value="{{ old('sector') }}" class="sf-field">
                </div>
            </div>
            <div>
                <label for="note" class="mb-1.5 block text-sm font-medium">Not</label>
                <textarea id="note" name="note" rows="4" class="w-full rounded-[8px] border border-gray-200 px-3 py-2 text-sm">{{ old('note') }}</textarea>
            </div>
            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" name="kvkk_accepted" value="1" class="mt-1" @checked(old('kvkk_accepted'))>
                <span>Kişisel verilerimin teklif sürecinde işlenmesini kabul ediyorum.</span>
            </label>
            @error('kvkk_accepted')<p class="text-sm text-sale">{{ $message }}</p>@enderror

            <button type="submit" class="sf-btn-primary">Teklif iste</button>
        </form>
    </div>
@endsection
