<x-guest-layout>
    <h1 class="font-display text-2xl font-bold">Create account</h1>
    <p class="mt-1 text-sm text-ink/60">Start tracking your invoices and payments.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" name="name" class="mt-1" :value="old('name')" required autofocus
                autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1" :value="old('email')" required
                autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" name="password" type="password" class="mt-1" required
                autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1"
                required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>
        <div>
            <label class="flex items-start gap-2 text-sm text-ink/80">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms'))
                    class="mt-0.5 rounded border-rule text-primary focus:ring-primary">
                <span>
                    I am 18 or older and I agree to the
                    <a href="{{ route('terms') }}" target="_blank" class="font-medium text-primary underline">Terms of
                        Service</a>
                    and the
                    <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-primary underline">Privacy
                        Policy</a>.
                </span>
            </label>
            <x-input-error :messages="$errors->get('terms')" class="mt-1" />
        </div>

        <x-primary-button class="w-full">Create account</x-primary-button>
    </form>

    <p class="mt-6 text-sm text-ink/60">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Log in</a>
    </p>
</x-guest-layout>
