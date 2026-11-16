<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">Dashboard</h1>
    </x-slot>

    <div class="max-w-4xl space-y-8">
        <div>
            <p class="text-sm text-ink/60">Welcome back,</p>
            <p class="font-display text-2xl font-bold">{{ Auth::user()->name }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Customers</p>
                <p class="mt-2 font-mono text-3xl font-medium">{{ Auth::user()->customers()->count() }}</p>
                <a href="{{ route('customers.index') }}"
                   class="mt-3 inline-block text-sm font-medium text-primary hover:underline">View customers</a>
            </div>

            <div class="rounded-lg border border-dashed border-rule bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Invoices</p>
                <p class="mt-2 text-sm text-ink/60">
                    Paid, pending and overdue totals will appear here once invoices are added.
                </p>
            </div>
        </div>

        <div>
            <h2 class="font-display text-lg font-semibold">Quick actions</h2>
            <div class="mt-3 flex flex-wrap gap-3">
                <x-button-link :href="route('customers.create')">
                    <x-icon name="plus" class="h-4 w-4" /> Add customer
                </x-button-link>
            </div>
        </div>
    </div>
</x-app-layout>