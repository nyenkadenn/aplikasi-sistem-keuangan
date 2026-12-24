<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#8e1f2a">
<link rel="icon" href="{{ route('app.favicon') }}" type="image/png">
<link rel="preload" href="{{ route('martinus.asset', 'dm-sans.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ route('martinus.asset', ['file' => 'app.css', 'v' => substr((string) @md5_file(public_path('martinus/app.css')), 0, 8)]) }}">
<script src="{{ route('martinus.asset', ['file' => 'app.js', 'v' => substr((string) @md5_file(public_path('martinus/app.js')), 0, 8)]) }}" defer></script>
