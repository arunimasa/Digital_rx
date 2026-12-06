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
