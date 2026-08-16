@extends('site.layouts.app')

@section('content')
    @php
        $phone = (string) config('kosar.site.organization_phone');
        $mobile = (string) config('kosar.site.organization_mobile');
        $email = (string) config('kosar.site.organization_email');
        $address = (string) config('kosar.site.organization_address');
        $socials = [
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/share/1G9QHVW2oz/?mibextid=wwXIfr', 'icon' => 'facebook'],
            ['label' => 'X', 'url' => 'https://x.com/', 'icon' => 'x'],
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/kosar.grup/', 'icon' => 'instagram'],
            ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/kosar-grup', 'icon' => 'linkedin'],
        ];
    @endphp

    <div class="sf-wrap contact-page py-8 lg:py-12">
        <h1 class="contact-page__title">{{ $page->title }}</h1>

        @if (session('status'))
            <p class="mt-4 rounded-theme-base bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        <div class="contact-page__grid">
            <aside class="contact-page__info">
                <h2 class="contact-page__heading">İletişim Bilgileri</h2>
                <p class="contact-page__lead">Mesajınızı iletin, ilgili ekibimiz en kısa sürede dönüş yapsın.</p>

                <h3 class="contact-page__subheading">Mağazamız</h3>
                <p class="contact-page__text">
                    Genel bilgi, talep ve iş birliği görüşmeleri için aşağıdaki iletişim kanallarından bize ulaşabilirsiniz.
                    Mesajlarınıza mesai saatleri içinde hızlıca dönüş sağlarız.
                </p>

                <h4 class="contact-page__label">Mağaza Adresimiz</h4>
                @if ($address !== '')
                    <p class="contact-page__text">{{ $address }}</p>
                @endif

                <div class="contact-page__channels">
                    @if ($phone !== '')
                        <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="contact-page__channel">{{ $phone }}</a>
                    @endif
                    @if ($mobile !== '')
                        <a href="tel:{{ preg_replace('/\s+/', '', $mobile) }}" class="contact-page__channel">{{ $mobile }}</a>
                    @endif
                    @if ($email !== '')
                        <a href="mailto:{{ $email }}" class="contact-page__channel">{{ $email }}</a>
                    @endif
                </div>

                <p class="contact-page__follow">Bizi takip edin.</p>
                <ul class="contact-page__socials" aria-label="Sosyal medya">
                    @foreach ($socials as $social)
                        <li>
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="contact-page__social" aria-label="{{ $social['label'] }}">
                                @include('site.partials.social-icon', ['name' => $social['icon']])
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>

            <div class="contact-page__form-wrap">
                <p class="contact-page__form-intro">Aşağıdaki formdan mesajınızı iletebilirsiniz.</p>
                @include('site.partials.contact-form')
            </div>
        </div>
    </div>
@endsection
