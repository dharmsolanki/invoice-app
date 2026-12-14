<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">Dashboard</h1>
    </x-slot>

    @php
        $inr = fn (int $paise) => \App\Support\Money::inr(\App\Support\Money::fromPaise($paise));
    @endphp

    <div class="max-w-4xl space-y-8">
        <div>
            <p class="text-sm text-ink/60">Welcome back,</p>
            <p class="font-display text-2xl font-bold">{{ Auth::user()->name }}</p>
        </div>

        {{-- Invoice totals (cancelled invoices are not counted) --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Billed</p>
                <p class="mt-2 font-mono text-2xl font-medium">{{ $inr($stats['billed_paise']) }}</p>
                <p class="mt-1 text-xs text-ink/60">
                    {{ $stats['invoice_count'] }} {{ \Illuminate\Support\Str::plural('invoice', $stats['invoice_count']) }}
                </p>
            </div>

            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Received</p>
                <p class="mt-2 font-mono text-2xl font-medium text-paid">{{ $inr($stats['received_paise']) }}</p>
                <p class="mt-1 text-xs text-ink/60">Voided payments not counted</p>
            </div>

            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Outstanding</p>
                <p class="mt-2 font-mono text-2xl font-medium text-pending">{{ $inr($stats['outstanding_paise']) }}</p>
                <p class="mt-1 text-xs text-ink/60">
                    {{ $stats['unpaid_count'] }} unpaid {{ \Illuminate\Support\Str::plural('invoice', $stats['unpaid_count']) }}
                </p>
            </div>

            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Overdue</p>
                <p class="mt-2 font-mono text-2xl font-medium {{ $stats['overdue_paise'] > 0 ? 'text-overdue' : '' }}">
                    {{ $inr($stats['overdue_paise']) }}
                </p>
                <p class="mt-1 text-xs text-ink/60">
                    {{ $stats['overdue_count'] }} {{ \Illuminate\Support\Str::plural('invoice', $stats['overdue_count']) }} past due date
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Customers</p>
                <p class="mt-2 font-mono text-3xl font-medium">{{ Auth::user()->customers()->count() }}</p>
                <a href="{{ route('customers.index') }}"
                   class="mt-3 inline-block text-sm font-medium text-primary hover:underline">View customers</a>
            </div>

            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Invoices</p>
                <p class="mt-2 font-mono text-3xl font-medium">{{ $stats['invoice_count'] }}</p>
                <a href="{{ route('invoices.index') }}"
                   class="mt-3 inline-block text-sm font-medium text-primary hover:underline">View invoices</a>
            </div>
        </div>

        <div>
            <h2 class="font-display text-lg font-semibold">Quick actions</h2>
            <div class="mt-3 flex flex-wrap gap-3">
                <x-button-link :href="route('invoices.create')">
                    <x-icon name="plus" class="h-4 w-4" /> New invoice
                </x-button-link>
                <x-button-link :href="route('customers.create')" variant="secondary">
                    <x-icon name="plus" class="h-4 w-4" /> Add customer
                </x-button-link>
            </div>
        </div>
    </div>
</x-app-layout>