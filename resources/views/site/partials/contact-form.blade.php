<form method="post" action="{{ route('contact.store') }}" class="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1.4fr)_minmax(16rem,0.8fr)]">
    @csrf
    <div class="space-y-4">
        <h2 class="text-xl font-medium text-gray-950">Bize yazın</h2>
        <p class="text-sm text-gray-600">Mesajınıza mesai saatleri içinde dönüş yapılır. Toplu alım için <a href="/teklif/" class="underline">teklif formunu</a> kullanın.</p>

        <div class="hidden" aria-hidden="true">
            <label for="website">Website</label>
            <input id="website" type="text" name="website" value="{{ old('website') }}" tabindex="-1" autocomplete="off">
        </div>

        <div>
            <label for="contact-name" class="mb-1.5 block text-sm font-medium">Ad soyad</label>
            <input id="contact-name" name="name" value="{{ old('name') }}" class="sf-field" required>
            @error('name')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="contact-phone" class="mb-1.5 block text-sm font-medium">Telefon</label>
                <input id="contact-phone" name="phone" value="{{ old('phone') }}" class="sf-field" required>
                @error('phone')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="contact-email" class="mb-1.5 block text-sm font-medium">E-posta</label>
                <input id="contact-email" name="email" type="email" value="{{ old('email') }}" class="sf-field" required>
                @error('email')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="contact-subject" class="mb-1.5 block text-sm font-medium">Konu</label>
            <select id="contact-subject" name="subject" class="sf-field">
                <option value="">Seçin</option>
                @foreach (config('kosar.contact.subjects') as $subject)
                    <option value="{{ $subject }}" @selected(old('subject') === $subject)>{{ $subject }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="contact-message" class="mb-1.5 block text-sm font-medium">Mesaj</label>
            <textarea id="contact-message" name="message" rows="6" class="w-full rounded-[8px] border border-gray-200 px-3 py-2 text-sm" required>{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-start gap-2 text-sm text-gray-700">
            <input type="checkbox" name="kvkk_accepted" value="1" class="mt-1" @checked(old('kvkk_accepted'))>
            <span>Kişisel verilerimin iletişim talebim kapsamında işlenmesini kabul ediyorum.</span>
        </label>
        @error('kvkk_accepted')<p class="text-sm text-sale">{{ $message }}</p>@enderror

        <button type="submit" class="sf-btn-primary">Mesaj gönder</button>
    </div>

    <aside class="h-fit rounded-theme-base border border-gray-100 p-6">
        <h2 class="text-lg font-medium text-gray-950">Mağaza</h2>
        @if (config('kosar.site.organization_address'))
            <p class="mt-4 text-sm leading-6 text-gray-600">{{ config('kosar.site.organization_address') }}</p>
        @endif
        @if (config('kosar.site.organization_phone'))
            <p class="mt-3 text-sm">
                <a href="tel:{{ config('kosar.site.organization_phone') }}" class="font-medium text-gray-950 hover:underline">{{ config('kosar.site.organization_phone') }}</a>
            </p>
        @endif
        @if (config('kosar.site.organization_email'))
            <p class="mt-2 text-sm">
                <a href="mailto:{{ config('kosar.site.organization_email') }}" class="text-gray-700 hover:underline">{{ config('kosar.site.organization_email') }}</a>
            </p>
        @endif
    </aside>
</form>
