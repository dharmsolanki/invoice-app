@props(['status' => 'pending'])

@php
    $styles = [
        'paid'      => 'border-paid bg-paid-soft text-paid',
        'partial'   => 'border-primary bg-primary/10 text-primary',
        'pending'   => 'border-pending bg-pending-soft text-pending',
        'overdue'   => 'border-overdue bg-overdue-soft text-overdue',
        'cancelled' => 'border-rule bg-paper text-ink/60',
    ];
    $labels = [
        'paid'      => 'Paid',
        'partial'   => 'Partial',
        'pending'   => 'Pending',
        'overdue'   => 'Overdue',
        'cancelled' => 'Cancelled',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-sm border px-2 py-0.5 font-mono text-[11px] font-medium uppercase tracking-widest ' . ($styles[$status] ?? $styles['pending'])]) }}>
    {{ $labels[$status] ?? ucfirst($status) }}
</span>