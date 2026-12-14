<x-app-layout>
    <x-slot name="header">
        <h1 class="font-display text-xl font-bold">Business profile</h1>
    </x-slot>

    <x-flash />

    <form method="POST" action="{{ route('business-profile.update') }}" x-data="{ submitting: false }" @submit="submitting = true"
        class="max-w-2xl space-y-5 rounded-lg border border-rule bg-white p-6">
        @csrf
        @method('PUT')

        <p class="text-sm text-ink/60">
            These details appear on your invoices. Add your GSTIN to charge GST on invoices.
        </p>

        <div>
            <x-input-label for="business_name" value="Business name *" />
            <x-text-input id="business_name" name="business_name" class="mt-1" maxlength="255" required
                :value="old('business_name', $profile?->business_name)" />
            <x-input-error :messages="$errors->get('business_name')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="gstin" value="GSTIN" />
            <x-text-input id="gstin" name="gstin" maxlength="15" placeholder="15-character GSTIN"
                class="mt-1 font-mono uppercase" :value="old('gstin', $profile?->gstin)" />
            <p class="mt-1 text-xs text-ink/60">Leave empty if you are not GST registered. You will not be able to add
                GST on invoices.</p>
            <x-input-error :messages="$errors->get('gstin')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="address" value="Address" />
            <textarea id="address" name="address" rows="3" maxlength="1000"
                class="mt-1 block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">{{ old('address', $profile?->address) }}</textarea>
            <x-input-error :messages="$errors->get('address')" class="mt-1" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="phone" value="Phone" />
                <x-text-input id="phone" name="phone" inputmode="numeric" maxlength="15"
                    placeholder="10-digit mobile" class="mt-1 font-mono" :value="old('phone', $profile?->phone)" />
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" maxlength="255" class="mt-1"
                    :value="old('email', $profile?->email)" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
        </div>

        <div>
            <x-input-label for="upi_id" value="UPI ID" />
            <x-text-input id="upi_id" name="upi_id" maxlength="100" placeholder="name@bank" class="mt-1 font-mono"
                :value="old('upi_id', $profile?->upi_id)" />
            <p class="mt-1 text-xs text-ink/60">Customers will use this to pay you from the invoice QR.</p>
            <x-input-error :messages="$errors->get('upi_id')" class="mt-1" />
        </div>

        
        {{-- Bank details: bade amount ke liye (UPI limit se upar) --}}
        <div class="space-y-5 rounded border border-rule p-4">
            <div>
                <p class="text-sm font-semibold">Bank details</p>
                <p class="mt-1 text-xs text-ink/60">
                    Shown on your invoices so customers can pay by bank transfer, mainly for amounts above the UPI
                    limit. Fill bank name, account number and IFSC together, or leave all empty.
                </p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="bank_name" value="Bank name" />
                    <x-text-input id="bank_name" name="bank_name" maxlength="100" class="mt-1"
                        :value="old('bank_name', $profile?->bank_name)" />
                    <x-input-error :messages="$errors->get('bank_name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="account_holder" value="Account holder name" />
                    <x-text-input id="account_holder" name="account_holder" maxlength="100" class="mt-1"
                        :value="old('account_holder', $profile?->account_holder)" />
                    <p class="mt-1 text-xs text-ink/60">Optional. Business name is used if empty.</p>
                    <x-input-error :messages="$errors->get('account_holder')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="account_number" value="Account number" />
                    <x-text-input id="account_number" name="account_number" inputmode="numeric" maxlength="18"
                        class="mt-1 font-mono" :value="old('account_number', $profile?->account_number)" />
                    <x-input-error :messages="$errors->get('account_number')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="ifsc" value="IFSC" />
                    <x-text-input id="ifsc" name="ifsc" maxlength="11" placeholder="SBIN0001234"
                        class="mt-1 font-mono uppercase" :value="old('ifsc', $profile?->ifsc)" />
                    <x-input-error :messages="$errors->get('ifsc')" class="mt-1" />
                </div>
            </div>
        </div>

        <div class="rounded border border-rule bg-paper p-4 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink/60">Declaration</p>
            <p class="mt-2 text-ink/80">{{ \App\Support\Declaration::text() }}</p>

            @if ($acceptance)
                <p class="mt-3 flex items-center gap-2 font-medium text-paid">
                    <x-icon name="check" class="h-4 w-4" />
                    Accepted on {{ $acceptance->accepted_at->format('d M Y, h:i A') }}
                </p>
            @else
                <label for="declaration" class="mt-3 flex items-start gap-2">
                    <input id="declaration" type="checkbox" name="declaration" value="1"
                        @checked(old('declaration')) required
                        class="mt-0.5 rounded border-rule text-primary focus:ring-primary">
                    <span>I have read and accept this declaration.</span>
                </label>
                <x-input-error :messages="$errors->get('declaration')" class="mt-1" />
            @endif
        </div>

        <div class="pt-2">
            <x-primary-button x-bind:disabled="submitting">
                <span x-text="submitting ? 'Saving…' : 'Save profile'">Save profile</span>
            </x-primary-button>
        </div>
    </form>
</x-app-layout>
