<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Invoice App') }}</title>
    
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
    <div class="min-h-screen lg:grid lg:grid-cols-2">

        {{-- Brand panel (desktop only) --}}
        <div class="hidden flex-col justify-between bg-ink p-12 text-white lg:flex">
            <a href="{{ url('/') }}" class="font-display text-xl font-bold tracking-tight">
                {{ config('app.name', 'Invoice App') }}
            </a>

            <div>
                <p class="font-display text-3xl font-bold leading-tight">
                    Every invoice numbered.<br>Every payment on record.
                </p>
                <p class="mt-4 max-w-sm text-sm text-white/70">
                    Create invoices, track what is paid, and keep UTR details in one place.
                </p>
            </div>

            <p class="text-xs text-white/50">&copy; {{ date('Y') }} {{ config('app.name', 'Invoice App') }}</p>
        </div>

        {{-- Form side --}}
        <div class="flex min-h-screen flex-col justify-center px-6 py-12 sm:px-12 lg:min-h-0">
            <div class="mx-auto w-full max-w-sm">
                <a href="{{ url('/') }}" class="mb-8 block font-display text-xl font-bold tracking-tight lg:hidden">
                    {{ config('app.name', 'Invoice App') }}
                </a>

                {{ $slot }}

                <p class="mt-10 flex gap-4 text-xs text-ink/50">
                    <a href="{{ route('terms') }}" class="hover:underline">Terms of Service</a>
                    <a href="{{ route('privacy') }}" class="hover:underline">Privacy Policy</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>