<x-app-layout :title="__('Medicines')">
    <x-slot name="header">
        <x-page-header :title="__('Medicines')">
            <x-slot name="actions">
                <x-btn :href="route('medicines.import')" variant="secondary">{{ __('Import from Excel') }}</x-btn>
                <x-btn :href="route('medicines.create')">+ {{ __('Add medicine') }}</x-btn>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Brand or generic name') }}" class="flex-1 min-w-[200px] border-gray-300 rounded-md shadow-sm">
            <select name="company_id" class="border-gray-300 rounded-md shadow-sm">
                <option value="">{{ __('All companies') }}</option>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="status" class="border-gray-300 rounded-md shadow-sm">
                <option value="">{{ __('Active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                <option value="all" @selected(request('status') === 'all')>{{ __('All') }}</option>
            </select>
            <x-btn>{{ __('Search') }}</x-btn>
        </form>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">{{ __('Brand name') }}</th>
                        <th class="px-4 py-3">{{ __('Generic') }}</th>
                        <th class="px-4 py-3">{{ __('Strength') }}</th>
                        <th class="px-4 py-3">{{ __('Form') }}</th>
                        <th class="px-4 py-3">{{ __('Company') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($medicines as $m)
                    <tr class="border-t {{ $m->is_active ? '' : 'text-gray-400' }}">
                        <td class="px-4 py-2 font-medium">{{ $m->brand_name }} @unless($m->is_active)<span class="text-xs">({{ __('Inactive') }})</span>@endunless</td>
                        <td class="px-4 py-2">{{ $m->generic?->name }}</td>
                        <td class="px-4 py-2">{{ $m->strength }}</td>
                        <td class="px-4 py-2">{{ $m->dosage_form }}</td>
                        <td class="px-4 py-2">{{ $m->company?->name }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('medicines.edit', $m) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('No medicines found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $medicines->links() }}</div>
    </div>
</x-app-layout>
