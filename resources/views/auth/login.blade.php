<x-guest-layout>
    <h1 class="page-title !text-3xl">{{ __('Log in') }}</h1>
    <p class="mt-2 text-sm text-gray-600">{{ __('Use the email and password your administrator gave you.') }}</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" class="py-2.5" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <div class="flex items-baseline justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="link text-sm" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" class="py-2.5" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="flex items-center gap-2 text-sm text-gray-700">
            <input id="remember_me" type="checkbox" name="remember"> {{ __('Remember me') }}
        </label>
        <x-btn size="lg" class="w-full">{{ __('Log in') }}</x-btn>
    </form>
</x-guest-layout>
