@extends('field.layouts.app')

@section('title', $customer ? 'Cari düzenle' : 'Yeni cari')
@section('heading', $customer ? 'Cari bilgileri' : 'Yeni cari')
@section('subheading', $customer ? $customer->displayName() : 'Kaydedince sipariş listesi açılır')
@section('back', $customer ? route('field.orders.create', $customer) : route('field.index'))

@section('content')
    <form class="form" method="POST" action="{{ $customer ? route('field.customers.update', $customer) : route('field.customers.store') }}" data-once>
        @csrf
        @if ($customer) @method('PUT') @endif

        @php
            $fields = [
                'Firma' => [
                    ['company_name', 'Firma / mağaza adı', $customer?->company_name, true, ['autocomplete' => 'organization']],
                    ['first_name', 'Yetkili adı', $customer?->first_name, true, ['half' => true]],
                    ['last_name', 'Soyadı', $customer?->last_name, false, ['half' => true]],
                    ['phone', 'Telefon', $customer?->phone, true, ['type' => 'tel', 'inputmode' => 'tel']],
                    ['email', 'E-posta', $customer?->contactEmail(), false, ['type' => 'email', 'inputmode' => 'email']],
                ],
                'Fatura' => [
                    ['tax_office', 'Vergi dairesi', $customer?->tax_office, false, ['half' => true]],
                    ['tax_number', 'Vergi / TC no', $customer?->tax_number, false, ['half' => true, 'inputmode' => 'numeric', 'maxlength' => 11]],
                ],
                'Teslimat adresi' => [
                    ['city', 'İl', $address?->city, true, ['half' => true]],
                    ['district', 'İlçe', $address?->district, true, ['half' => true]],
                    ['address_line_1', 'Açık adres', $address?->address_line_1, true, ['textarea' => true]],
                ],
            ];
        @endphp

        @foreach ($fields as $legend => $rows)
            <fieldset>
                <legend>{{ $legend }}</legend>
                @foreach ($rows as [$name, $label, $value, $required, $opt])
                    <div @class(['field', 'field--half' => $opt['half'] ?? false])>
                        <label for="{{ $name }}">{{ $label }}@unless ($required) <span>(isteğe bağlı)</span>@endunless</label>
                        @if ($opt['textarea'] ?? false)
                            <textarea id="{{ $name }}" name="{{ $name }}" rows="3" @required($required) @error($name) aria-invalid="true" @enderror>{{ old($name, $value) }}</textarea>
                        @else
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $opt['type'] ?? 'text' }}"
                                   value="{{ old($name, $value) }}" @required($required)
                                   autocomplete="{{ $opt['autocomplete'] ?? 'off' }}"
                                   @isset($opt['inputmode']) inputmode="{{ $opt['inputmode'] }}" @endisset
                                   @isset($opt['maxlength']) maxlength="{{ $opt['maxlength'] }}" @endisset
                                   @error($name) aria-invalid="true" @enderror>
                        @endif
                        @error($name)<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </fieldset>
        @endforeach

        <button class="btn btn--primary btn--block">{{ $customer ? 'Bilgileri kaydet' : 'Kaydet ve siparişe geç' }}</button>
    </form>
@endsection
