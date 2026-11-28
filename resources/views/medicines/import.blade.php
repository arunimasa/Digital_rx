<x-app-layout :title="__('Import medicines')">
    <x-slot name="header"><x-page-header :title="__('Import medicines from Excel')" /></x-slot>

    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
            <div class="text-sm text-gray-700 space-y-2">
                <p>{{ __('Upload an Excel (.xlsx) or CSV file. The first row must be the column headings:') }}</p>
                <p class="font-mono bg-gray-50 border rounded p-2">Brand Name | Generic | Strength | Dosage Form | Company</p>
                <p>{{ __('Only "Brand Name" is required. Columns can be in any order. A row with the same brand, strength, form and company updates the existing medicine instead of adding a copy.') }}</p>
                <a href="{{ route('medicines.import.template') }}" class="inline-block text-indigo-700 underline">{{ __('Download sample Excel file') }}</a>
            </div>

            <form method="POST" action="{{ route('medicines.import.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3"
                  x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <input type="file" name="file" accept=".xlsx,.csv" required class="text-sm">
                <x-btn x-bind:disabled="busy"><span x-show="!busy">{{ __('Import') }}</span><span x-show="busy" x-cloak>{{ __('Importing…') }}</span></x-btn>
                <x-input-error :messages="$errors->get('file')" class="w-full" />
            </form>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <h3 class="px-4 py-3 border-b font-semibold text-gray-800">{{ __('Import history') }}</h3>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-2">{{ __('Date') }}</th><th class="px-4 py-2">{{ __('File') }}</th>
                        <th class="px-4 py-2">{{ __('By') }}</th><th class="px-4 py-2">{{ __('Status') }}</th>
                        <th class="px-4 py-2">{{ __('Saved') }}</th><th class="px-4 py-2">{{ __('Failed') }}</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($imports as $i)
                    <tr class="border-t">
                        <td class="px-4 py-2 whitespace-nowrap">{{ $i->created_at->format('d M Y H:i') }}</td>
                        <td class="px-4 py-2">{{ $i->file_name }}</td>
                        <td class="px-4 py-2">{{ $i->user?->name }}</td>
                        <td class="px-4 py-2 {{ $i->status === 'failed' ? 'text-red-700' : '' }}">{{ __(ucfirst($i->status)) }}</td>
                        <td class="px-4 py-2">{{ $i->success_rows }} / {{ $i->total_rows }}</td>
                        <td class="px-4 py-2 {{ $i->failed_rows ? 'text-red-700' : '' }}">{{ $i->failed_rows }}</td>
                        <td class="px-4 py-2 text-right">@if ($i->errors)<a class="text-indigo-700 hover:underline" href="{{ route('medicines.import.show', $i) }}">{{ __('Errors') }}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ __('No imports yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $imports->links() }}
    </div>
</x-app-layout>
