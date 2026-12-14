@php
    $startYear = (int) substr($invoice->financial_year, 0, 4);
    $fyStart = $startYear . '-04-01';
    $fyEnd = ($startYear + 1) . '-03-31';
    $maxDate = today()->toDateString() < $fyEnd ? today()->toDateString() : $fyEnd;

    $trim = fn($v) => rtrim(rtrim((string) $v, '0'), '.') === '' ? '0' : rtrim(rtrim((string) $v, '0'), '.');

    $old = old('items');
    $blankRow = [
        'key' => 0,
        'description' => '',
        'hsn_code' => '',
        'quantity' => '1',
        'rate' => '',
        'gst_rate' => $hasGstin ? '' : '0',
    ];

    if (is_array($old) && count($old)) {
        $initialRows = collect($old)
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
            ->all();
    } elseif ($invoice->items->isNotEmpty()) {
        $initialRows = $invoice->items
            ->values()
            ->map(
                fn($item, $i) => [
                    'key' => $i,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code ?? '',
                    'quantity' => (string) $item->quantity,
                    'rate' => (string) $item->rate,
                    'gst_rate' => $trim($item->gst_rate),
                ],
            )
            ->all();
    } else {
        $initialRows = [$blankRow];
    }

    $formErrors = $errors->getBag('default')->toArray();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">Edit invoice <span class="font-mono">{{ $invoice->invoice_number }}</span></h1>
    </x-slot>

    @if ($limited)
        {{-- Payment hai: sirf due date + notes --}}
        <div class="mb-6 max-w-4xl rounded border border-pending/30 bg-pending-soft px-4 py-3 text-sm text-pending">
            This invoice has payments, so the customer, date and items are locked. You can change the due date and
            notes. To change amounts, void the payments first, or cancel this invoice and create a new one.
        </div>

        <form method="POST" action="{{ route('invoices.update', $invoice->id) }}" autocomplete="off"
            x-data="{ submitting: false }" @submit="submitting = true" class="max-w-4xl space-y-6">
            @csrf
            @method('PUT')

            <x-input-error :messages="$errors->get('items')" />

            <div class="space-y-1 rounded-lg border border-rule bg-white p-6 text-sm">
                <p><span class="text-ink/60">Customer:</span> {{ $invoice->customerDetails()['name'] }}</p>
                <p><span class="text-ink/60">Invoice date:</span> {{ $invoice->invoice_date->format('d M Y') }}</p>
                <p><span class="text-ink/60">Total:</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($invoice->total) }}</span></p>
            </div>

            <div class="grid gap-5 rounded-lg border border-rule bg-white p-6 sm:grid-cols-3">
                <div>
                    <x-input-label for="due_date" value="Due date" />
                    <x-text-input id="due_date" name="due_date" type="date" class="mt-1"
                        :value="old('due_date', $invoice->due_date?->toDateString())"
                        min="{{ $invoice->invoice_date->toDateString() }}" data-datepicker />
                    <x-input-error :messages="$errors->get('due_date')" class="mt-1" />
                </div>

                <div class="sm:col-span-3">
                    <x-input-label for="notes" value="Notes" />
                    <textarea id="notes" name="notes" rows="4" maxlength="1000"
                        class="mt-1 block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">{{ old('notes', $invoice->notes) }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Saving…' : 'Save changes'">Save changes</span>
                </x-primary-button>
                <x-button-link :href="route('invoices.show', $invoice->id)" variant="secondary">Cancel</x-button-link>
            </div>
        </form>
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

        <form method="POST" action="{{ route('invoices.update', $invoice->id) }}" autocomplete="off"
            x-data="invoiceForm({ rows: @js($initialRows), errors: @js($formErrors), defaultGst: @js($hasGstin ? '' : '0') })"
            @submit="submitting = true" @pageshow.window="if ($event.persisted) window.location.reload()"
            class="max-w-4xl space-y-6">
            @csrf
            @method('PUT')

            {{-- Details --}}
            <div class="grid gap-5 rounded-lg border border-rule bg-white p-6 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <x-input-label for="customer_id" value="Customer *" />
                    <x-select-input id="customer_id" name="customer_id" class="mt-1" required>
                        <option value="">Choose a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id', $invoice->customer_id) == $customer->id)>
                                {{ $customer->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('customer_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="invoice_date" value="Invoice date *" />
                    <x-text-input id="invoice_date" name="invoice_date" type="date" class="mt-1"
                        :value="old('invoice_date', $invoice->invoice_date->toDateString())" min="{{ $fyStart }}"
                        max="{{ $maxDate }}" data-datepicker required />
                    <p class="mt-1 text-xs text-ink/60">Must stay in {{ $invoice->financial_year }}.</p>
                    <x-input-error :messages="$errors->get('invoice_date')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="due_date" value="Due date" />
                    <x-text-input id="due_date" name="due_date" type="date" class="mt-1"
                        :value="old('due_date', $invoice->due_date?->toDateString())" data-datepicker />
                    <x-input-error :messages="$errors->get('due_date')" class="mt-1" />
                </div>

                <div>
                    <span class="block text-sm font-medium text-ink">Invoice number</span>
                    <p class="mt-2 font-mono text-sm">{{ $invoice->invoice_number }}</p>
                    <p class="mt-1 text-xs text-ink/60">Cannot be changed.</p>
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
                                type="number" step="0.01" min="0.01" inputmode="decimal" class="mt-1 font-mono"
                                required />
                            <p class="mt-1 text-xs text-overdue" x-show="err(row.key, 'quantity')"
                                x-text="err(row.key, 'quantity')"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-ink/60">Rate (₹) *</label>
                            <x-text-input x-model="row.rate" x-bind:name="'items[' + row.key + '][rate]'" type="number"
                                step="0.01" min="0" inputmode="decimal" class="mt-1 font-mono" required />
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
                        class="mt-1 block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">{{ old('notes', $invoice->notes) }}</textarea>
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

            <div class="flex items-center gap-3">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Saving…' : 'Save changes'">Save changes</span>
                </x-primary-button>
                <x-button-link :href="route('invoices.show', $invoice->id)" variant="secondary">Cancel</x-button-link>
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