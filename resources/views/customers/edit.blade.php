<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">Edit customer</h1>
    </x-slot>

    <form method="POST" action="{{ route('customers.update', $customer->id) }}"
          x-data="{ submitting: false }" @submit="submitting = true"
          class="max-w-2xl space-y-5 rounded-lg border border-rule bg-white p-6">
        @csrf
        @method('PUT')

        @if ($customer->invoices_count > 0)
            <p class="rounded border border-rule bg-paper px-3 py-2 text-xs text-ink/70">
                Changes apply to new invoices only. The {{ $customer->invoices_count }}
                existing {{ \Illuminate\Support\Str::plural('invoice', $customer->invoices_count) }}
                keep the details they were created with.
            </p>
        @endif

        <div>
            <x-input-label for="name" value="Name *" />
            <x-text-input id="name" name="name" class="mt-1" :value="old('name', $customer->name)" required maxlength="255" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="phone" value="Phone" />
                <x-text-input id="phone" name="phone" inputmode="numeric" maxlength="15"
                              placeholder="10-digit mobile" class="mt-1 font-mono" :value="old('phone', $customer->phone)" />
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" maxlength="255"
                              class="mt-1" :value="old('email', $customer->email)" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
        </div>

        <div>
            <x-input-label for="gstin" value="GSTIN" />
            <x-text-input id="gstin" name="gstin" maxlength="15"
                          placeholder="15-character GSTIN" class="mt-1 font-mono uppercase" :value="old('gstin', $customer->gstin)" />
            <p class="mt-1 text-xs text-ink/60">Optional. 15 characters.</p>
            <x-input-error :messages="$errors->get('gstin')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="address" value="Address" />
            <textarea id="address" name="address" rows="3" maxlength="1000"
                      class="mt-1 block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">{{ old('address', $customer->address) }}</textarea>
            <x-input-error :messages="$errors->get('address')" class="mt-1" />
        </div>

        <div class="flex items-center gap-3 pt-2">
            <x-primary-button x-bind:disabled="submitting">
                <span x-text="submitting ? 'Saving…' : 'Save changes'">Save changes</span>
            </x-primary-button>
            <x-button-link :href="route('customers.index')" variant="secondary">Cancel</x-button-link>
        </div>
    </form>
</x-app-layout>