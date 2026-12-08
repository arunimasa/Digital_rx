<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0E5A47">

        <title>{{ $attributes->get('title') ? $attributes->get('title') . ' · ' : '' }}{{ __('Digital Rx') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body x-data="{ nav: false }" @keydown.escape="nav = false">
        @include('layouts.navigation')

        <div class="lg:pl-64">
            <main class="min-h-screen px-4 sm:px-6 lg:px-10 pt-6 pb-16">
                <div class="mx-auto max-w-7xl">
                    {{-- Back: the previous page in this app; the dashboard when the page was opened directly --}}
                    @unless (request()->routeIs('dashboard'))
                        <button type="button"
                                @click="document.referrer.startsWith(location.origin) && history.length > 1 ? history.back() : (location.href = @js(route('dashboard')))"
                                class="mb-3 inline-flex items-center gap-1.5 rounded-md px-2 py-1 -ml-2 text-sm font-medium text-gray-600 hover:bg-gray-200/70 hover:text-gray-900 print:hidden">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-7-7 7 7 7"/></svg>
                            {{ __('Back') }}
                        </button>
                    @endunless

                    @isset($header)
                        <div class="mb-6">{{ $header }}</div>
                    @endisset

                    <x-flash />

                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
