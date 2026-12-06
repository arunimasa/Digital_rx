<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0E5A47">
        <title>{{ __('Digital Rx') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white">
        <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- Brand side --}}
            <div class="relative hidden overflow-hidden bg-brand-700 lg:flex lg:flex-col lg:justify-between p-12 text-brand-50">
                <span aria-hidden="true" class="rx-mark pointer-events-none absolute -bottom-24 -right-10 !text-[26rem] !text-brand-600/60">℞</span>
                <div class="relative text-lg font-semibold text-white" style="font-stretch:115%">{{ __('Digital Rx') }}</div>
                <div class="relative max-w-md">
                    <p class="text-4xl font-bold leading-tight text-white" style="font-stretch:112%">{{ __('Prescriptions for your chamber, in Bangla and English.') }}</p>
                    <p class="mt-4 text-brand-100">{{ __('Register patients, write safe prescriptions and print them with your header and signature.') }}</p>
                </div>
                <div class="relative text-sm text-brand-200">{{ \App\Models\Setting::get('clinic_name') }}</div>
            </div>

            {{-- Form side --}}
            <div class="flex min-h-screen flex-col px-6 py-8 sm:px-12 lg:min-h-0">
                <div class="flex items-center justify-between">
                    <a href="/" class="flex items-center gap-2 lg:invisible">
                        <span class="rx-mark !text-3xl">℞</span>
                        <span class="font-semibold" style="font-stretch:115%">{{ __('Digital Rx') }}</span>
                    </a>
                    <div class="flex rounded-md border border-gray-200 p-0.5 text-sm">
                        <a href="{{ route('locale', 'bn') }}" @class(['rounded px-3 py-1', 'bg-brand-600 text-white' => app()->getLocale() === 'bn', 'text-gray-600 hover:text-gray-900' => app()->getLocale() !== 'bn'])>বাংলা</a>
                        <a href="{{ route('locale', 'en') }}" @class(['rounded px-3 py-1', 'bg-brand-600 text-white' => app()->getLocale() === 'en', 'text-gray-600 hover:text-gray-900' => app()->getLocale() !== 'en'])>English</a>
                    </div>
                </div>
                <div class="flex flex-1 items-center">
                    <div class="mx-auto w-full max-w-sm py-10">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
