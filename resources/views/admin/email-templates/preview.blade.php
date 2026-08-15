<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $subject }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 40px auto; padding: 0 16px; color: #111; line-height: 1.5; }
        h1 { font-size: 1.4rem; }
        .footer { color: #666; font-size: 12px; margin-top: 24px; }
    </style>
</head>
<body>
    <p style="color:#666;font-size:12px;">Konu: {{ $subject }}</p>
    <h1>{{ $title }}</h1>
    <div>{!! nl2br(e($body)) !!}</div>
    @if ($footer)
        <p class="footer">{{ $footer }}</p>
    @endif
</body>
</html>
