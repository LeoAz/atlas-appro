<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? 'Approfuel v2.0' }}</title>

<link rel="icon" href="{{ asset('favicon/favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('favicon/apple-touch-icon.png') }}">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

<style>[x-cloak]{display:none !important}</style>

@vite(['resources/css/app.css', 'resources/js/app.js'])
