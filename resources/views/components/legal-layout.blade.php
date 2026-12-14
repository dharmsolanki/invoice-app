@props(['title' => 'Legal'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title }} | {{ config('app.name', 'Invoice App') }}</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
        <header class="mb-8 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="font-display text-xl font-bold tracking-tight">
                {{ config('app.name', 'Invoice App') }}
            </a>
            <a href="{{ url('/') }}" class="text-sm font-medium text-primary hover:underline">Back to app</a>
        </header>

        <main class="rounded-lg border border-rule bg-white p-6 sm:p-10">
            <h1 class="font-display text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-1 text-xs text-ink/60">Last updated: {{ config('legal.updated') }}</p>

            <div class="mt-8 space-y-6 text-sm leading-relaxed text-ink/80">
                {{ $slot }}
            </div>
        </main>

        <footer class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-xs text-ink/60">
            <a href="{{ route('terms') }}" class="hover:underline">Terms of Service</a>
            <a href="{{ route('privacy') }}" class="hover:underline">Privacy Policy</a>
            <span>&copy; {{ date('Y') }} {{ config('legal.name') }}</span>
        </footer>
    </div>
</body>
</html>