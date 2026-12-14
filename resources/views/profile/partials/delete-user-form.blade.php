<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Deleting your account permanently erases your business profile, customers, invoices and payments.
            This cannot be undone. Download your data in "Export your data" above first.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6"
              x-data="{ typed: '', submitting: false }" @submit="submitting = true">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                All your customers, invoices and payments will be deleted permanently. Customer payment links
                will stop working.
            </p>

            <div class="mt-6">
                <x-input-label for="confirmation" value="Type DELETE (in capital letters) to confirm" />

                <x-text-input
                    id="confirmation"
                    name="confirmation"
                    type="text"
                    class="mt-1 block w-3/4 font-mono"
                    placeholder="DELETE"
                    autocomplete="off"
                    x-model="typed"
                />

                <x-input-error :messages="$errors->userDeletion->get('confirmation')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3" x-bind:disabled="typed !== 'DELETE' || submitting">
                    <span x-text="submitting ? 'Deleting…' : 'Delete Account'">{{ __('Delete Account') }}</span>
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>