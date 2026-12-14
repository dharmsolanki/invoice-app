<x-public-layout :title="'Invoice ' . $invoice->invoice_number">
    <div class="space-y-6 rounded-lg border border-rule bg-white p-6 sm:p-8">

        {{-- Seller --}}
        <div>
            <p class="font-display text-xl font-bold">{{ $seller['business_name'] ?? 'Seller' }}</p>
            @if (!empty($seller['address']))
                <p class="mt-1 whitespace-pre-line text-sm text-ink/60">{{ $seller['address'] }}</p>
            @endif
        </div>

        {{-- Invoice --}}
        <div class="flex items-start justify-between gap-3 border-t border-rule pt-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Invoice</p>
                <p class="mt-1 font-mono text-lg font-medium">{{ $invoice->invoice_number }}</p>
                <p class="mt-1 text-sm text-ink/60">
                    {{ $invoice->invoice_date->format('d M Y') }}
                    @if ($invoice->due_date)
                        &middot; Due {{ $invoice->due_date->format('d M Y') }}
                    @endif
                </p>
            </div>
            <x-status-badge :status="$invoice->display_status" />
        </div>

        {{-- Amounts --}}
        <div class="space-y-2 rounded border border-rule bg-paper p-4 text-sm">
            <div class="flex justify-between">
                <span class="text-ink/60">Invoice total</span>
                <span class="font-mono">{{ \App\Support\Money::inr($total) }}</span>
            </div>
            @if ((float) $paid > 0)
                <div class="flex justify-between">
                    <span class="text-ink/60">Paid so far</span>
                    <span class="font-mono">{{ \App\Support\Money::inr($paid) }}</span>
                </div>
            @endif
            <div class="flex justify-between border-t border-rule pt-2 text-base font-semibold">
                <span>Amount due</span>
                <span class="font-mono">{{ \App\Support\Money::inr($balance) }}</span>
            </div>
        </div>

        {{-- Payment --}}
        @if ($invoice->isCancelled())
            <p class="text-sm font-medium text-ink/70">
                This invoice has been cancelled. No payment is needed.
            </p>
        @elseif ($balancePaise <= 0)
            <p class="flex items-center gap-2 text-sm font-medium text-paid">
                <x-icon name="check" class="h-4 w-4" /> Payment received. Thank you.
            </p>
        @elseif ($overLimit)
            <div class="rounded border border-rule bg-paper p-3 text-sm text-ink/70">
                This amount is above the UPI limit of {{ \App\Support\Money::inr(\App\Support\Upi::LIMIT) }}.
                Please pay by bank transfer (NEFT / RTGS / IMPS) as agreed with the seller.
            </div>
        @elseif ($upiLink)
            <div class="space-y-4">
                <x-button-link :href="$upiLink" class="w-full">
                    Pay {{ \App\Support\Money::inr($balance) }} with UPI
                </x-button-link>
                <p class="text-xs text-ink/60">The button works on a phone with a UPI app. On a computer, open this page on your phone.</p>

                <div class="rounded border border-rule bg-paper p-3 text-sm" x-data="{ copied: false }">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">UPI ID</p>
                    <div class="mt-1 flex items-center justify-between gap-3">
                        <span class="break-all font-mono">{{ $upiId }}</span>
                        <button type="button"
                                @click="navigator.clipboard.writeText(@js($upiId)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                class="inline-flex shrink-0 items-center gap-1 rounded px-2 py-1 text-xs font-semibold text-primary hover:bg-primary/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                            <x-icon name="copy" class="h-4 w-4" />
                            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                        </button>
                    </div>
                </div>
            </div>
        @else
            <p class="text-sm text-ink/70">Please pay as agreed with the seller.</p>
        @endif

        {{-- Bank details: jab UPI nahi chal sakta (limit se upar ya UPI ID nahi). --}}
        @if ($bank && $balancePaise > 0 && ! $invoice->isCancelled() && ($overLimit || ! $upiLink))
            <div class="rounded border border-rule bg-paper p-3 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Bank transfer details</p>
                <dl class="mt-2 space-y-1">
                    <div class="flex gap-2">
                        <dt class="text-ink/60">Name:</dt>
                        <dd>{{ $bank['name'] }}</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="text-ink/60">Bank:</dt>
                        <dd>{{ $bank['bank'] }}</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="text-ink/60">A/C no:</dt>
                        <dd class="font-mono">{{ $bank['account'] }}</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="text-ink/60">IFSC:</dt>
                        <dd class="font-mono">{{ $bank['ifsc'] }}</dd>
                    </div>
                </dl>
            </div>
        @endif
    </div>
</x-public-layout>