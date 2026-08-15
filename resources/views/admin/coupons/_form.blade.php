    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
          class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif
        <div>
            <label class="kg-label">Kod</label>
            <input name="code" value="{{ old('code', $coupon->code) }}" class="kg-field font-mono uppercase" required>
            @error('code')<p class="kg-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="kg-label">Açıklama</label>
            <input name="description" value="{{ old('description', $coupon->description) }}" class="kg-field">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label">Tür</label>
                <select name="type" class="kg-field">
                    @foreach (['percent' => 'Yüzde', 'fixed_cart' => 'Sabit tutar', 'free_shipping' => 'Ücretsiz kargo'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $coupon->type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">Tutar / yüzde</label>
                <input name="amount" type="number" step="0.01" min="0" value="{{ old('amount', $coupon->amount) }}" class="kg-field" required>
            </div>
        </div>
        <div>
            <label class="kg-label">Minimum sepet</label>
            <input name="minimum_total" type="number" step="0.01" value="{{ old('minimum_total', $coupon->minimum_total) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Kullanım limiti</label>
            <input name="usage_limit" type="number" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}" class="kg-field">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="grants_free_shipping" value="0">
            <input type="checkbox" name="grants_free_shipping" value="1" @checked(old('grants_free_shipping', $coupon->grants_free_shipping))>
            Ücretsiz kargo verir
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
            Aktif
        </label>
        <div class="flex gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.coupons.index') }}" class="kg-btn-secondary">Vazgeç</a>
        </div>
    </form>
