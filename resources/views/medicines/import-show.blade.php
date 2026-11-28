<x-app-layout :title="__('Import errors')">
    <x-slot name="header"><x-page-header :title="__('Import errors') . ' · ' . $import->file_name" /></x-slot>
    <div class="py-6 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left"><tr><th class="px-4 py-2">{{ __('Row') }}</th><th class="px-4 py-2">{{ __('Error') }}</th></tr></thead>
                <tbody>
                @foreach ($import->errors ?? [] as $e)
                    <tr class="border-t"><td class="px-4 py-2">{{ $e['row'] }}</td><td class="px-4 py-2 text-red-700">{{ $e['error'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <a href="{{ route('medicines.import') }}" class="inline-block mt-4 text-indigo-700 underline">{{ __('Back') }}</a>
    </div>
</x-app-layout>
