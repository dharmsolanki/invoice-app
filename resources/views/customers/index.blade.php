<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-display text-xl font-bold">Customers</h1>
            <x-button-link :href="route('customers.create')">
                <x-icon name="plus" class="h-4 w-4" /> Add customer
            </x-button-link>
        </div>
    </x-slot>

    <x-flash />

    <x-data-table>
        <x-slot name="head">
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>GSTIN</th>
            </tr>
        </x-slot>

        @forelse ($customers as $customer)
            <tr>
                <td class="font-medium">{{ $customer->name }}</td>
                <td class="font-mono">{{ $customer->phone }}</td>
                <td>{{ $customer->email }}</td>
                <td class="font-mono">{{ $customer->gstin }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="py-10 text-center text-ink/60">
                    No customers yet.
                    <a href="{{ route('customers.create') }}" class="font-medium text-primary hover:underline">Add your first customer</a>
                </td>
            </tr>
        @endforelse
    </x-data-table>

    <div class="mt-4">{{ $customers->links() }}</div>
</x-app-layout>