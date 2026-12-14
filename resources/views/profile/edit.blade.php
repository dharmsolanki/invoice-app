<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

                        @if (auth()->user()->hasVerifiedEmail())
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        <section class="space-y-4">
                            <header>
                                <h2 class="text-lg font-medium text-gray-900">Export your data</h2>
                                <p class="mt-1 text-sm text-gray-600">
                                    Download your records as CSV files. They open in Excel. Voided payments and
                                    cancelled invoices are included and marked.
                                </p>
                            </header>

                            <div class="flex flex-wrap gap-3">
                                <x-button-link :href="route('export.invoices')" variant="secondary">
                                    Invoices
                                </x-button-link>
                                <x-button-link :href="route('export.payments')" variant="secondary">
                                    Payments
                                </x-button-link>
                                <x-button-link :href="route('export.customers')" variant="secondary">
                                    Customers
                                </x-button-link>
                            </div>
                        </section>
                    </div>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
