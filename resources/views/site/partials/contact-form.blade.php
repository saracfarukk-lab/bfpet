<form method="post" action="{{ route('contact.store') }}" class="contact-form">
    @csrf

    <div class="hidden" aria-hidden="true">
        <label for="website">Website</label>
        <input id="website" type="text" name="website" value="{{ old('website') }}" tabindex="-1" autocomplete="off">
    </div>

    <div class="contact-form__row contact-form__row--2">
        <div class="contact-form__field">
            <label for="contact-name">Adınız *</label>
            <input id="contact-name" name="name" value="{{ old('name') }}" class="sf-field" required autocomplete="name">
            @error('name')<p class="contact-form__error">{{ $message }}</p>@enderror
        </div>
        <div class="contact-form__field">
            <label for="contact-email">Mail *</label>
            <input id="contact-email" name="email" type="email" value="{{ old('email') }}" class="sf-field" required autocomplete="email">
            @error('email')<p class="contact-form__error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="contact-form__row contact-form__row--2">
        <div class="contact-form__field">
            <label for="contact-phone">Telefon *</label>
            <input id="contact-phone" name="phone" value="{{ old('phone') }}" class="sf-field" required autocomplete="tel">
            @error('phone')<p class="contact-form__error">{{ $message }}</p>@enderror
        </div>
        <div class="contact-form__field">
            <label for="contact-subject">Konu *</label>
            <input id="contact-subject" name="subject" value="{{ old('subject') }}" class="sf-field" required maxlength="200">
            @error('subject')<p class="contact-form__error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="contact-form__field">
        <label for="contact-message">Mesajınız</label>
        <textarea id="contact-message" name="message" rows="8" class="contact-form__textarea" required maxlength="4000">{{ old('message') }}</textarea>
        @error('message')<p class="contact-form__error">{{ $message }}</p>@enderror
    </div>

    <label class="contact-form__kvkk">
        <input type="checkbox" name="kvkk_accepted" value="1" @checked(old('kvkk_accepted'))>
        <span>Kişisel verilerimin iletişim talebim kapsamında işlenmesini kabul ediyorum.</span>
    </label>
    @error('kvkk_accepted')<p class="contact-form__error">{{ $message }}</p>@enderror

    <button type="submit" class="sf-btn-primary contact-form__submit">Gönder</button>
</form>
