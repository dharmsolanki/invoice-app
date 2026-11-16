<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-display text-xl font-bold">Design test</h1>
            <x-button-link href="#">
                <x-icon name="plus" class="h-4 w-4" /> Primary action
            </x-button-link>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-8">
        <section class="space-y-3">
            <h2 class="font-display text-lg font-semibold">Buttons</h2>
            <div class="flex flex-wrap gap-3">
                <x-primary-button>Primary</x-primary-button>
                <x-secondary-button>Secondary</x-secondary-button>
                <x-danger-button>Danger</x-danger-button>
                <x-button-link href="#" variant="secondary">Link secondary</x-button-link>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-lg font-semibold">Status badges</h2>
            <div class="flex flex-wrap gap-3">
                <x-status-badge status="paid" />
                <x-status-badge status="pending" />
                <x-status-badge status="overdue" />
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-lg font-semibold">Icons</h2>
            <div class="flex flex-wrap gap-4 text-ink">
                <x-icon name="plus" /> <x-icon name="users" /> <x-icon name="user" />
                <x-icon name="layout-dashboard" /> <x-icon name="file-text" /> <x-icon name="log-out" />
                <x-icon name="check" /> <x-icon name="x" /> <x-icon name="search" />
                <x-icon name="menu" /> <x-icon name="alert-circle" />
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-lg font-semibold">Table</h2>
            <x-data-table>
                <x-slot name="head">
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Status</th>
                    </tr>
                </x-slot>
                <tr>
                    <td class="font-mono">INV-2026-0001</td>
                    <td>Ramesh Traders</td>
                    <td><x-status-badge status="paid" /></td>
                </tr>
                <tr>
                    <td class="font-mono">INV-2026-0002</td>
                    <td>Suresh Store</td>
                    <td><x-status-badge status="pending" /></td>
                </tr>
            </x-data-table>
        </section>
    </div>
</x-app-layout>