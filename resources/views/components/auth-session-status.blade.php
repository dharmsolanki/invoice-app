@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded border border-paid/30 bg-paid-soft px-4 py-3 text-sm font-medium text-paid']) }}>
        {{ $status }}
    </div>
@endif