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
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    <div x-data="{ open: false }" class="min-h-screen lg:flex">

        {{-- Mobile overlay --}}
        <div class="fixed inset-0 z-30 bg-ink/50 lg:hidden print:hidden" :class="open ? '' : 'hidden'"
            @click="open = false"></div>

        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink text-white transition-transform lg:static lg:translate-x-0 lg:shrink-0 print:hidden"
            :class="open ? 'translate-x-0' : '-translate-x-full'">

            <div class="flex h-16 items-center px-6 border-b border-white/10">
                <a href="{{ route('dashboard') }}" class="font-display text-lg font-bold tracking-tight">
                    {{ config('app.name', 'Invoice App') }}
                </a>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                @php
                    $links = [
                        [
                            'label' => 'Dashboard',
                            'route' => 'dashboard',
                            'match' => 'dashboard',
                            'icon' => 'layout-dashboard',
                        ],
                        [
                            'label' => 'Customers',
                            'route' => 'customers.index',
                            'match' => 'customers.*',
                            'icon' => 'users',
                        ],
                        [
                            'label' => 'Invoices',
                            'route' => 'invoices.index',
                            'match' => 'invoices.*',
                            'icon' => 'file-text',
                        ],
                        [
                            'label' => 'Business profile',
                            'route' => 'business-profile.edit',
                            'match' => 'business-profile.*',
                            'icon' => 'building-2',
                        ],
                    ];
                @endphp

                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}"
                        class="flex items-center gap-3 rounded px-3 py-2 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60
                  {{ request()->routeIs($link['match']) ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <x-icon :name="$link['icon']" class="h-4 w-4" />
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 px-6 py-4">
                <div class="truncate text-sm font-medium">{{ Auth::user()->name }}</div>
                <div class="truncate text-xs text-white/60">{{ Auth::user()->email }}</div>
                <div class="mt-3 flex gap-4 text-sm">
                    <a href="{{ route('profile.edit') }}" class="text-white/70 hover:text-white">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-white/70 hover:text-white">Log out</button>
                    </form>
                </div>
                <div class="mt-4 flex gap-3 text-xs text-white/50">
                    <a href="{{ route('terms') }}" class="hover:text-white">Terms</a>
                    <a href="{{ route('privacy') }}" class="hover:text-white">Privacy</a>
                </div>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center gap-3 border-b border-rule bg-white px-4 sm:px-8 print:hidden">
                <button type="button"
                    class="rounded p-2 text-ink hover:bg-paper focus:outline-none focus-visible:ring-2 focus-visible:ring-primary lg:hidden"
                    @click="open = true" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    @isset($header)
                        {{ $header }}
                    @endisset
                </div>
            </header>

            <main class="flex-1 px-4 py-8 sm:px-8 print:p-0">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>

</html>
