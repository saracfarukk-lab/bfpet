<!DOCTYPE html>
<html lang="tr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Giriş') · {{ config('kosar.site.organization_name') }} Yönetim</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body flex min-h-full items-center justify-center px-4 py-12"
      style="background: radial-gradient(circle at top, rgb(16 16 68 / 0.35), transparent 40%), linear-gradient(165deg, #0a0a2e 0%, #101044 55%, #0c0c36 100%);">
    <div class="w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>
