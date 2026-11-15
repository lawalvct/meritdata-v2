<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#2e3192">
<link rel="icon" type="image/png" href="{{ asset(config('school.logo')) }}">
<link rel="apple-touch-icon" href="{{ asset(config('school.logo')) }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
