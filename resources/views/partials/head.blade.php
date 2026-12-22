<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'KostFlow') : config('app.name', 'KostFlow') }}
</title>

<link rel="icon" type="image/png" href="{{ asset('images/kostflow-logo.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/kostflow-logo.png') }}">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance