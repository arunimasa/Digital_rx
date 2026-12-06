<x-app-layout :title="__('Import errors')">
    <x-slot name="header"><x-page-header :title="__('Import errors') . ' · ' . $import->file_name" /></x-slot>
    <div class="max-w-3xl">
        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>{{ __('Row') }}</th><th>{{ __('Error') }}</th></tr></thead>
                <tbody>
                @foreach ($import->errors ?? [] as $e)
                    <tr><td>{{ $e['row'] }}</td><td class="text-red-700">{{ $e['error'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <a href="{{ route('medicines.import') }}" class="inline-block mt-4 link">{{ __('Back') }}</a>
    </div>
</x-app-layout>
