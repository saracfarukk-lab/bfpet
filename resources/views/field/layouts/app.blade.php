<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b1f41">
    <title>@yield('title') · {{ config('kosar.site.organization_name') }} Saha</title>
    <link rel="icon" href="/images/brand/bfpet-favicon.png">
    @vite(['resources/css/field.css', 'resources/js/field.js'])
</head>
<body class="@yield('body_class')">
    <header class="top">
        @hasSection('back')
            <a class="top__back" href="@yield('back')" aria-label="Geri">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
            </a>
        @endif
        <div class="top__text">
            <h1>@yield('heading')</h1>
            @hasSection('subheading')<p>@yield('subheading')</p>@endif
        </div>
        @yield('top_action')
    </header>

    <main>
        @if (session('status'))
            <p class="notice notice--ok" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="notice notice--error" role="alert">
                @foreach (array_unique($errors->all()) as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
