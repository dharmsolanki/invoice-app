<x-guest-layout>
    <h1 class="font-display text-2xl font-bold">Log in</h1>
    <p class="mt-1 text-sm text-ink/60">Enter your details to continue.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1"
                          :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="text-sm font-medium text-primary hover:underline">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" name="password" type="password" class="mt-1"
                          required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm">
            <input id="remember_me" type="checkbox" name="remember"
                   class="rounded border-rule text-primary focus:ring-primary">
            Remember me
        </label>

        <x-primary-button class="w-full">Log in</x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-sm text-ink/60">
            New here?
            <a href="{{ route('register') }}" class="font-medium text-primary hover:underline">Create an account</a>
        </p>
    @endif
</x-guest-layout>