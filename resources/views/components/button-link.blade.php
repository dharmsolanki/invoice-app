@props(['variant' => 'primary'])

@php
    $variants = [
        'primary'   => 'bg-primary text-white hover:bg-primary-dark',
        'secondary' => 'border border-rule bg-white text-ink hover:bg-paper',
    ];
@endphp

<a {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded px-4 py-2 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 ' . ($variants[$variant] ?? $variants['primary'])]) }}>
    {{ $slot }}
</a>