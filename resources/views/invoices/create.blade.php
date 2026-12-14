@php
    $old = old('items');
    $blankRow = [
        'key' => 0,
        'description' => '',
        'hsn_code' => '',
        'quantity' => '1',
        'rate' => '',
        'gst_rate' => $hasGstin ? '' : '0',
    ];

    $initialRows =
        is_array($old) && count($old)
            ? collect($old)
                ->map(
                    fn($r, $k) => [
                        'key' => (int) $k,
                        'description' => $r['description'] ?? '',
                        'hsn_code' => $r['hsn_code'] ?? '',
                        'quantity' => $r['quantity'] ?? '1',
                        'rate' => $r['rate'] ?? '',
                        'gst_rate' => (string) ($r['gst_rate'] ?? ''),
                    ],
                )
                ->values()
                ->all()
            : [$blankRow];

    $formErrors = $errors->getBag('default')->toArray();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">New invoice</h1>
    </x-slot>

    @if ($customers->isEmpty())
        <div class="max-w-xl rounded-lg border border-dashed border-rule bg-white p-6">
            <p class="text-sm text-ink/70">Add at least one customer before creating an invoice.</p>
            <x-button-link :href="route('customers.create')" class="mt-4">
                <x-icon name="plus" class="h-4 w-4" /> Add customer
            </x-button-link>
        </div>
    @elseif (!$ready)
        <div class="max-w-xl rounded-lg border border-dashed border-rule bg-white p-6">
            <p class="text-sm text-ink/70">
                Complete your business profile and accept the declaration before creating invoices.
            </p>
            <x-button-link :href="route('business-profile.edit')" class="mt-4">Open business profile</x-button-link>
        </div>
    @else
        @unless ($hasGstin)
            <div
                class="mb-6 flex max-w-4xl items-start gap-3 rounded border border-pending/30 bg-pending-soft px-4 py-3 text-sm text-pending">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <p>
                    GST cannot be added because your GSTIN is not in your business profile.
                    <a href="{{ route('business-profile.edit') }}" class="font-semibold underline">Add your GSTIN</a> to
                    charge GST.
                </p>
            </div>
        @endunless
        <form method="POST" action="{{ route('invoices.store') }}" autocomplete="off" x-data="invoiceForm({ rows: @js($initialRows), errors: @js($formErrors), defaultGst: @js($hasGstin ? '' : '0') })"
            @submit="submitting = true" @pageshow.window="if ($event.persisted) window.location.reload()"
            class="max-w-4xl space-y-6">
            @csrf
            <input type="hidden" name="client_token" value="{{ old('client_token', $clientToken) }}">

            {{-- Details --}}
            <div class="grid gap-5 rounded-lg border border-rule bg-white p-6 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <x-input-label for="customer_id" value="Customer *" />
                    <x-select-input id="customer_id" name="customer_id" class="mt-1" required>
                        <option value="">Choose a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}
                            </option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('customer_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="invoice_date" value="Invoice date *" />
                    <x-text-input id="invoice_date" name="invoice_date" type="date" class="mt-1" :value="old('invoice_date', today()->toDateString())"
                        max="{{ today()->toDateString() }}" data-datepicker required />
                    <x-input-error :messages="$errors->get('invoice_date')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="due_date" value="Due date" />
                    <x-text-input id="due_date" name="due_date" type="date" class="mt-1" :value="old('due_date')" data-datepicker />
                    <x-input-error :messages="$errors->get('due_date')" class="mt-1" />
                </div>


                {{-- Invoice number: Auto ya Manual --}}
                <div class="sm:col-span-3" x-data="{ mode: @js(old('number_mode', 'auto')) }">
                    <span class="block text-sm font-medium text-ink">Invoice number</span>

                    <div class="mt-2 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="number_mode" value="auto" x-model="mode"
                                class="border-rule text-primary focus:ring-primary">
                            Auto
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="number_mode" value="manual" x-model="mode"
                                class="border-rule text-primary focus:ring-primary">
                            Manual
                        </label>
                    </div>

                    <p class="mt-2 text-xs text-ink/60" x-show="mode === 'auto'">
                        The next number in your series is added automatically.
                    </p>

                    <div x-show="mode === 'manual'" x-cloak class="mt-2 max-w-xs">
                        <x-text-input id="invoice_number" name="invoice_number" maxlength="16"
                            x-bind:disabled="mode !== 'manual'" placeholder="e.g. ABC/001" class="font-mono uppercase"
                            :value="old('invoice_number')" />
                        <p class="mt-1 text-xs text-ink/60">
                            Up to 16 characters: letters, numbers, - and /. Must be unique.
                            Manual numbers are not part of your automatic series, so keep your own numbering
                            consecutive without gaps or repeats.
                        </p>
                    </div>

                    <x-input-error :messages="$errors->get('invoice_number')" class="mt-1" />
                    <x-input-error :messages="$errors->get('number_mode')" class="mt-1" />
                </div>
            </div>

            {{-- Items --}}
            <div class="space-y-3">
                <h2 class="font-display text-lg font-semibold">Items</h2>
                <x-input-error :messages="$errors->get('items')" />

                <template x-for="(row, i) in rows" :key="row.key">
                    <div class="grid gap-3 rounded-lg border border-rule bg-white p-4 sm:grid-cols-12">
                        <div class="sm:col-span-12">
                            <label class="block text-xs font-medium text-ink/60">Description *</label>
                            <x-text-input x-model="row.description" x-bind:name="'items[' + row.key + '][description]'"
                                maxlength="255" placeholder="Item or service" class="mt-1" required />
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'description')"
                                x-text="err(row.key, 'description')"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-ink/60">HSN / SAC</label>
                            <x-text-input x-model="row.hsn_code" x-bind:name="'items[' + row.key + '][hsn_code]'"
                                inputmode="numeric" maxlength="8" class="mt-1 font-mono" />
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'hsn_code')"
                                x-text="err(row.key, 'hsn_code')"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-ink/60">Quantity *</label>
                            <x-text-input x-model="row.quantity" x-bind:name="'items[' + row.key + '][quantity]'"
                                type="number" step="0.01" min="0.01" inputmode="decimal"
                                class="mt-1 font-mono" required />
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'quantity')"
                                x-text="err(row.key, 'quantity')"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-ink/60">Rate (₹) *</label>
                            <x-text-input x-model="row.rate" x-bind:name="'items[' + row.key + '][rate]'"
                                type="number" step="0.01" min="0" inputmode="decimal"
                                class="mt-1 font-mono" required />
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'rate')"
                                x-text="err(row.key, 'rate')"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-ink/60">GST *</label>
                            <x-select-input x-model="row.gst_rate" x-bind:name="'items[' + row.key + '][gst_rate]'"
                                class="mt-1" required>
                                @if ($hasGstin)
                                    <option value="">Select</option>
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="18">18%</option>
                                    <option value="40">40%</option>
                                @else
                                    <option value="0">0% (no GSTIN)</option>
                                @endif
                            </x-select-input>
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'gst_rate')"
                                x-text="err(row.key, 'gst_rate')"></p>
                        </div>

                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-ink/60">Line total</label>
                            <p class="mt-1 py-2 font-mono text-sm font-medium" x-text="money(line(row).total)"></p>
                        </div>

                        <div class="flex items-end justify-end sm:col-span-1">
                            <button type="button" @click="remove(i)" :disabled="rows.length === 1"
                                class="rounded p-2 text-ink/60 hover:bg-paper hover:text-overdue focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-ink/60"
                                aria-label="Remove item">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </template>

                <x-secondary-button @click="add()" x-bind:disabled="rows.length >= 50">
                    <x-icon name="plus" class="h-4 w-4" /> Add item
                </x-secondary-button>
            </div>

            {{-- Notes + totals --}}
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <x-input-label for="notes" value="Notes" />
                    <textarea id="notes" name="notes" rows="4" maxlength="1000"
                        class="mt-1 block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">{{ old('notes') }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>

                <div class="space-y-2 rounded-lg border border-rule bg-white p-5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-ink/60">Subtotal</span>
                        <span class="font-mono" x-text="money(subtotal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink/60">GST</span>
                        <span class="font-mono" x-text="money(taxTotal)"></span>
                    </div>
                    <div class="flex justify-between border-t border-rule pt-2 text-base font-semibold">
                        <span>Total</span>
                        <span class="font-mono" x-text="money(grandTotal)"></span>
                    </div>
                    <p class="pt-1 text-xs text-ink/50">Preview only. The final amount is calculated when you save.</p>
                </div>
            </div>

            @if (session('similar_invoice'))
                @php $similar = session('similar_invoice'); @endphp
                <div class="rounded border border-pending/30 bg-pending-soft p-4 text-sm">
                    <p class="font-semibold text-pending">A similar invoice was created {{ $similar['when'] }}.</p>
                    <p class="mt-1 text-ink">
                        <span class="font-mono">{{ $similar['number'] }}</span>
                        for the same customer and the same total ({{ \App\Support\Money::inr($similar['total']) }}).
                    </p>
                    <label class="mt-3 flex items-start gap-2 text-ink">
                        <input type="checkbox" name="confirm_similar" value="1" required
                            class="mt-0.5 rounded border-rule text-primary focus:ring-primary">
                        <span>This is a different invoice. Create it.</span>
                    </label>
                </div>
            @endif

            <div class="flex items-center gap-3">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Saving…' : 'Create invoice'">Create invoice</span>
                </x-primary-button>
                <x-button-link :href="route('invoices.index')" variant="secondary">Cancel</x-button-link>
            </div>
        </form>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('invoiceForm', ({
                    rows,
                    errors,
                    defaultGst
                }) => ({
                    rows,
                    errors,
                    defaultGst,
                    submitting: false,
                    nextKey: rows.reduce((m, r) => Math.max(m, r.key), -1) + 1,
                    fmt: new Intl.NumberFormat('en-IN', {
                        style: 'currency',
                        currency: 'INR'
                    }),

                    add() {
                        if (this.rows.length >= 50) return;
                        this.rows.push({
                            key: this.nextKey++,
                            description: '',
                            hsn_code: '',
                            quantity: '1',
                            rate: '',
                            gst_rate: this.defaultGst
                        });
                    },
                    remove(i) {
                        if (this.rows.length > 1) this.rows.splice(i, 1);
                    },
                    err(key, field) {
                        const m = this.errors['items.' + key + '.' + field];
                        return m ? m[0] : '';
                    },
                    // Same integer math and half-up rounding as the server.
                    line(r) {
                        const q = Math.round((parseFloat(r.quantity) || 0) * 100);
                        const rt = Math.round((parseFloat(r.rate) || 0) * 100);
                        const g = Math.round((parseFloat(r.gst_rate) || 0) * 100);
                        const sub = Math.floor((q * rt + 50) / 100);
                        const tax = Math.floor((sub * g + 5000) / 10000);
                        return {
                            sub,
                            tax,
                            total: sub + tax
                        };
                    },
                    get subtotal() {
                        return this.rows.reduce((s, r) => s + this.line(r).sub, 0);
                    },
                    get taxTotal() {
                        return this.rows.reduce((s, r) => s + this.line(r).tax, 0);
                    },
                    get grandTotal() {
                        return this.subtotal + this.taxTotal;
                    },
                    money(paise) {
                        return this.fmt.format(paise / 100);
                    },
                }));
            });
        </script>
    @endif
</x-app-layout>
