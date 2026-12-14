<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-display text-xl font-bold">Invoices</h1>
            <x-button-link :href="route('invoices.create')">
                <x-icon name="plus" class="h-4 w-4" /> New invoice
            </x-button-link>
        </div>
    </x-slot>

    <x-flash />

    <x-data-table>
        <x-slot name="head">
            <tr>
                <th>Invoice</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Due</th>
                <th class="text-right">Total</th>
                <th>Status</th>
            </tr>
        </x-slot>

        @forelse ($invoices as $invoice)
            <tr>
                <td class="font-mono">
    <a href="{{ route('invoices.show', $invoice->id) }}" class="font-medium text-primary hover:underline">{{ $invoice->invoice_number }}</a>
</td>
                <td class="font-medium">{{ $invoice->customerDetails()['name'] }}</td>
                <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                <td>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                <td class="text-right font-mono">{{ \App\Support\Money::inr($invoice->total) }}</td>
                <td><x-status-badge :status="$invoice->display_status" /></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-ink/60">No invoices yet.</td>
            </tr>
        @endforelse
    </x-data-table>

    <div class="mt-4">{{ $invoices->links() }}</div>
</x-app-layout>
