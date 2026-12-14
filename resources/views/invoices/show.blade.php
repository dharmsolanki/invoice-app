<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="truncate font-display text-xl font-bold">
                <span class="font-mono text-lg">{{ $invoice->invoice_number }}</span>
            </h1>
            <div class="flex items-center gap-3">
                <x-button-link :href="route('invoices.index')" variant="secondary">Back</x-button-link>
                @unless ($invoice->isCancelled())
                    <x-button-link :href="route('invoices.edit', $invoice->id)" variant="secondary"
                        class="print:hidden">Edit</x-button-link>
                @endunless
                <x-primary-button type="button" onclick="window.print()">Print</x-primary-button>
            </div>
        </div>
    </x-slot>

    <x-flash />

    <div class="mb-6 max-w-4xl rounded-lg border border-rule bg-white p-4 text-sm print:hidden" x-data="{ copied: false }">
        <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Customer payment link</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <a href="{{ route('pay.show', $invoice->public_token) }}" target="_blank" rel="noopener"
                class="break-all font-mono text-primary hover:underline">{{ route('pay.show', $invoice->public_token) }}</a>
            <x-secondary-button
                @click="navigator.clipboard.writeText(@js(route('pay.show', $invoice->public_token))).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                <x-icon name="copy" class="h-4 w-4" />
                <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
            </x-secondary-button>
        </div>
    </div>

        @if ($invoice->isCancelled())
        <div class="mb-6 max-w-4xl rounded-lg border border-rule bg-paper p-4 text-sm">
            <p class="font-semibold">
                This invoice was cancelled on {{ $invoice->cancelled_at?->format('d M Y') }}.
            </p>
            <p class="mt-1 text-ink/70">Reason: {{ $invoice->cancel_reason }}</p>
        </div>
    @elseif ($payments->whereNull('voided_at')->isEmpty())
        <details class="mb-6 max-w-4xl print:hidden" @if ($errors->cancel->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-overdue">Cancel invoice</summary>
            <form method="POST" action="{{ route('invoices.cancel', $invoice->id) }}"
                x-data="{ submitting: false }"
                @submit="if (! confirm('Cancel this invoice? This cannot be undone.')) { $event.preventDefault(); return; } submitting = true"
                class="mt-3 max-w-md space-y-2 rounded border border-rule bg-white p-4">
                @csrf
                <label for="cancel_reason" class="block text-xs font-medium">Reason for cancelling *</label>
                <x-text-input id="cancel_reason" name="cancel_reason" maxlength="200" required
                    :value="old('cancel_reason')" />
                <x-input-error :messages="$errors->cancel->get('cancel_reason')" />
                <x-danger-button x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Cancelling…' : 'Cancel invoice'">Cancel invoice</span>
                </x-danger-button>
            </form>
        </details>
    @endif

    <div
        class="max-w-4xl space-y-8 rounded-lg border border-rule bg-white p-6 sm:p-10 print:max-w-none print:rounded-none print:border-0 print:p-0">

        {{-- Heading --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">{{ $invoice->document_title }}</p>
                <p class="mt-1 font-mono text-2xl font-medium">{{ $invoice->invoice_number }}</p>
            </div>
            <x-status-badge :status="$invoice->display_status" />
        </div>

        {{-- Parties --}}
        @php $seller = $invoice->seller_snapshot; @endphp

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">From</p>
                @if ($seller)
                    <p class="mt-1 font-medium">{{ $seller['business_name'] }}</p>
                    @if (!empty($seller['address']))
                        <p class="mt-1 whitespace-pre-line text-sm text-ink/70">{{ $seller['address'] }}</p>
                    @endif
                    @if (!empty($seller['gstin']))
                        <p class="mt-1 text-sm text-ink/70">GSTIN: <span class="font-mono">{{ $seller['gstin'] }}</span>
                        </p>
                    @endif
                    @if (!empty($seller['phone']))
                        <p class="mt-1 text-sm text-ink/70">Phone: <span class="font-mono">{{ $seller['phone'] }}</span>
                        </p>
                    @endif
                    @if (!empty($seller['email']))
                        <p class="mt-1 text-sm text-ink/70">{{ $seller['email'] }}</p>
                    @endif
                @else
                    <p class="mt-1 text-sm text-ink/60">Seller details were not recorded for this invoice.</p>
                @endif
            </div>

            @php
                $billTo = $invoice->customerDetails();
            @endphp
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Bill to</p>
                <p class="mt-1 font-medium">{{ $billTo['name'] }}</p>
                @if (!empty($billTo['address']))
                    <p class="mt-1 whitespace-pre-line text-sm text-ink/70">{{ $billTo['address'] }}</p>
                @endif
                @if (!empty($billTo['phone']))
                    <p class="mt-1 text-sm text-ink/70">Phone: <span class="font-mono">{{ $billTo['phone'] }}</span>
                    </p>
                @endif
                @if (!empty($billTo['gstin']))
                    <p class="mt-1 text-sm text-ink/70">GSTIN: <span class="font-mono">{{ $billTo['gstin'] }}</span>
                    </p>
                @endif
            </div>
        </div>

        <dl class="flex flex-wrap gap-x-10 gap-y-2 text-sm">
            <div class="flex gap-3">
                <dt class="text-ink/60">Invoice date</dt>
                <dd class="font-medium">{{ $invoice->invoice_date->format('d M Y') }}</dd>
            </div>
            <div class="flex gap-3">
                <dt class="text-ink/60">Due date</dt>
                <dd class="font-medium">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd>
            </div>
        </dl>

        {{-- Items --}}
        <x-data-table class="print:rounded-none">
            <x-slot name="head">
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Rate</th>
                    <th class="text-right">GST</th>
                    <th class="text-right">Amount</th>
                </tr>
            </x-slot>

            @foreach ($invoice->items as $item)
                <tr>
                    <td class="font-mono text-ink/60">{{ $item->position }}</td>
                    <td>
                        {{ $item->description }}
                        @if ($item->hsn_code)
                            <span class="block font-mono text-xs text-ink/60">HSN {{ $item->hsn_code }}</span>
                        @endif
                    </td>
                    <td class="text-right font-mono">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                    <td class="text-right font-mono">{{ \App\Support\Money::inr($item->rate) }}</td>
                    <td class="text-right font-mono">{{ rtrim(rtrim((string) $item->gst_rate, '0'), '.') }}%</td>
                    <td class="text-right font-mono">{{ \App\Support\Money::inr($item->line_subtotal) }}</td>
                </tr>
            @endforeach
        </x-data-table>

        {{-- Totals + notes --}}
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                @if ($invoice->notes)
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Notes</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-ink/70">{{ $invoice->notes }}</p>
                @endif

                                {{-- Bank details: paisa baaki ho aur invoice cancelled na ho tab. --}}
                @php
                    $bankProfile = auth()->user()->businessProfile;
                @endphp
                @if (! $invoice->isCancelled() && (float) $balance > 0 && $bankProfile?->hasBankDetails())
                    <div class="mt-6 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Bank details</p>
                        <dl class="mt-1 space-y-0.5 text-ink/80">
                            <div class="flex gap-2">
                                <dt class="text-ink/60">Name:</dt>
                                <dd>{{ $bankProfile->account_holder ?: $bankProfile->business_name }}</dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="text-ink/60">Bank:</dt>
                                <dd>{{ $bankProfile->bank_name }}</dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="text-ink/60">A/C no:</dt>
                                <dd class="font-mono">{{ $bankProfile->account_number }}</dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="text-ink/60">IFSC:</dt>
                                <dd class="font-mono">{{ $bankProfile->ifsc }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif
                {{-- QR: UPI ID ho to seedha UPI QR (amount bhara), warna customer pay link. --}}
                @if (! $invoice->isCancelled() && (float) $balance > 0)
                    @if (\App\Support\Upi::exceedsLimit($balance))
                        <p class="mt-6 max-w-xs text-xs text-ink/60">
                            Balance is above the UPI limit of {{ \App\Support\Money::inr(\App\Support\Upi::LIMIT) }}.
                            Please pay by bank transfer (NEFT / RTGS / IMPS).
                        </p>
                    @else
                        @php
                            $upiLink = \App\Support\Upi::link(
                                auth()->user()->businessProfile?->upi_id,
                                $invoice->seller_snapshot['business_name'] ?? '',
                                $balance,
                                'Invoice ' . $invoice->invoice_number,
                            );
                        @endphp
                        <div class="mt-6 inline-block text-center">
                            <div class="rounded border border-rule bg-white p-2">
                                {!! \App\Support\Qr::svg($upiLink ?? route('pay.show', $invoice->public_token), 140) !!}
                            </div>
                            <p class="mt-1 text-xs text-ink/60">
                                @if ($upiLink)
                                    Scan to pay {{ \App\Support\Money::inr($balance) }}
                                @else
                                    Scan to pay online
                                @endif
                            </p>
                        </div>
                    @endif
                @endif
            </div>

            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-ink/60">Subtotal</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($invoice->subtotal) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-ink/60">GST</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($invoice->tax_total) }}</span>
                </div>
                <div class="flex justify-between border-t border-rule pt-2 text-base font-semibold">
                    <span>Total</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($invoice->total) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-ink/60">Paid</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($paid) }}</span>
                </div>
                @unless ($invoice->isCancelled())
                    <div class="flex justify-between font-semibold">
                        <span>Balance due</span>
                        <span class="font-mono">{{ \App\Support\Money::inr($balance) }}</span>
                    </div>
                @endunless
            </div>
        </div>
    </div>
    <section class="mt-8 max-w-4xl space-y-6 print:hidden">
        <h2 class="font-display text-lg font-semibold">Payments</h2>

        @php
            $methodLabels = [
                'upi' => 'UPI',
                'bank_transfer' => 'Bank transfer',
                'cash' => 'Cash',
                'cheque' => 'Cheque',
                'other' => 'Other',
            ];
        @endphp

        @if ($errors->void->any())
            <x-input-error :messages="$errors->void->all()" />
        @endif

        <x-data-table>
            <x-slot name="head">
                <tr>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th class="text-right">Amount</th>
                    <th></th>
                </tr>
            </x-slot>

            @forelse ($payments as $payment)
                @php $dim = $payment->voided_at ? 'text-ink/40 line-through' : ''; @endphp
                <tr>
                    <td class="{{ $dim }}">{{ $payment->paid_on->format('d M Y') }}</td>
                    <td class="{{ $dim }}">{{ $methodLabels[$payment->method] ?? $payment->method }}</td>
                    <td class="font-mono {{ $dim }}">
                        {{ $payment->reference ?? '—' }}
                        @if ($payment->method === 'cheque' && ($payment->cheque_bank_name || $payment->cheque_bank_code))
                            <span
                                class="block font-sans text-xs">{{ $payment->cheque_bank_name ?? $payment->cheque_bank_code }}</span>
                        @endif
                    </td>
                    <td class="text-right font-mono {{ $dim }}">
                        {{ \App\Support\Money::inr($payment->amount) }}</td>
                    <td class="text-right">
                        @if ($payment->voided_at)
                            <span class="block text-xs text-ink/60">
                                Voided {{ $payment->voided_at->format('d M Y') }}@if ($payment->void_reason)
                                    : {{ $payment->void_reason }}
                                @endif
                            </span>
                        @else
                            <details class="inline-block text-left">
                                <summary
                                    class="cursor-pointer list-none rounded px-2 py-1 text-xs font-semibold text-overdue hover:bg-overdue-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-overdue">
                                    Void</summary>
                                <form method="POST" action="{{ route('payments.void', $payment->id) }}"
                                    x-data="{ submitting: false }"
                                    @submit="if (! confirm('Void this payment? This cannot be undone.')) { $event.preventDefault(); return; } submitting = true"
                                    class="mt-2 w-64 space-y-2 rounded border border-rule bg-white p-3">
                                    @csrf
                                    <label for="void_reason_{{ $payment->id }}"
                                        class="block text-xs font-medium">Reason for voiding *</label>
                                    <x-text-input id="void_reason_{{ $payment->id }}" name="void_reason"
                                        maxlength="200" required />
                                    <x-danger-button x-bind:disabled="submitting">
                                        <span x-text="submitting ? 'Voiding…' : 'Void payment'">Void payment</span>
                                    </x-danger-button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-ink/60">No payments recorded yet.</td>
                    </tr>
                @endforelse
            </x-data-table>

            @if ($balancePaise > 0 && ! $invoice->isCancelled())
                <form method="POST" action="{{ route('invoices.payments.store', $invoice->id) }}" autocomplete="off"
                    x-data="{ method: @js(old('method', 'upi')), submitting: false }" @submit="submitting = true"
                    @pageshow.window="if ($event.persisted) window.location.reload()"
                    class="space-y-5 rounded-lg border border-rule bg-white p-6">
                    @csrf
                    <input type="hidden" name="client_token" value="{{ old('client_token', $paymentToken) }}">

                    <h3 class="font-display font-semibold">Record payment</h3>
                    <x-input-error :messages="$errors->get('payment')" />

                    @if (session('shared_reference'))
                        <div class="rounded border border-pending/30 bg-pending-soft p-4 text-sm">
                            <p class="font-semibold text-pending">
                                {{ session('shared_reference_cheque') ? 'This cheque number is already recorded:' : 'This reference is already recorded for the same customer:' }}
                            </p>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-ink">
                                @foreach (session('shared_reference') as $m)
                                    <li>
                                        <span class="font-mono">{{ $m['invoice_number'] }}</span>:
                                        {{ \App\Support\Money::inr($m['amount']) }} on {{ $m['paid_on'] }}
                                    </li>
                                @endforeach
                            </ul>
                            <label class="mt-3 flex items-start gap-2 text-ink">
                                <input type="checkbox" name="confirm_shared_reference" value="1" required
                                    class="mt-0.5 rounded border-rule text-primary focus:ring-primary">
                                <span>I checked my bank statement and want to record this payment.</span>
                            </label>
                        </div>
                    @endif

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <x-input-label for="amount" value="Amount (₹) *" />
                            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                                max="{{ $balance }}" inputmode="decimal" class="mt-1 font-mono" :value="old('amount', $balance)"
                                required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="paid_on" value="Payment date *" />
                            <x-text-input id="paid_on" name="paid_on" type="date" class="mt-1"
                                min="{{ $invoice->invoice_date->toDateString() }}" max="{{ today()->toDateString() }}"
                                :value="old('paid_on', today()->toDateString())" data-datepicker required />
                            <x-input-error :messages="$errors->get('paid_on')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="method" value="Method *" />
                            <x-select-input id="method" name="method" class="mt-1" x-model="method" required>
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="other">Other</option>
                            </x-select-input>
                            <x-input-error :messages="$errors->get('method')" class="mt-1" />
                        </div>
                    </div>

                    <div x-show="method === 'cheque'" x-cloak>
                        <x-input-label for="cheque_ifsc" value="Bank IFSC (from the cheque) *" />
                        <x-text-input id="cheque_ifsc" name="cheque_ifsc" maxlength="11" placeholder="11-character IFSC"
                            class="mt-1 font-mono uppercase" x-bind:disabled="method !== 'cheque'"
                            x-bind:required="method === 'cheque'" :value="old('cheque_ifsc')" />
                        <x-input-error :messages="$errors->get('cheque_ifsc')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="reference">
                            <span
                                x-text="method === 'cheque' ? 'Cheque number (6 digits) *' : (['upi','bank_transfer'].includes(method) ? 'UTR / reference number *' : 'Reference (optional)')">UTR
                                / reference number *</span>
                        </x-input-label>
                        <x-text-input id="reference" name="reference" class="mt-1 font-mono uppercase"
                            x-bind:maxlength="method === 'cheque' ? 6 : 40"
                            x-bind:inputmode="method === 'cheque' ? 'numeric' : 'text'"
                            x-bind:required="['upi', 'bank_transfer', 'cheque'].includes(method)" :value="old('reference')" />
                        <x-input-error :messages="$errors->get('reference')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Notes" />
                        <x-text-input id="notes" name="notes" maxlength="500" class="mt-1" :value="old('notes')" />
                        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                    </div>

                    <x-primary-button x-bind:disabled="submitting">
                        <span x-text="submitting ? 'Saving…' : 'Record payment'">Record payment</span>
                    </x-primary-button>
                </form>
            @elseif ($invoice->isCancelled())
                <p class="text-sm text-ink/60">This invoice is cancelled. Payments cannot be added.</p>
            @else
                <p class="flex items-center gap-2 text-sm font-medium text-paid">
                    <x-icon name="check" class="h-4 w-4" /> This invoice is fully paid.
                </p>
            @endif
        </section>
    </x-app-layout>
