<x-app-layout :title="__('Medicines')">
    <x-slot name="header">
        <x-page-header :title="__('Medicines')">
            <x-slot name="actions">
                <x-btn :href="route('medicines.import')" variant="secondary">{{ __('Import from Excel') }}</x-btn>
                <x-btn :href="route('medicines.create')">+ {{ __('Add medicine') }}</x-btn>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div >
        <form method="GET" class="mb-4 flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Brand or generic name') }}" class="flex-1 min-w-[200px]">
            <select name="company_id" >
                <option value="">{{ __('All companies') }}</option>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="status" >
                <option value="">{{ __('Active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                <option value="all" @selected(request('status') === 'all')>{{ __('All') }}</option>
            </select>
            <x-btn>{{ __('Search') }}</x-btn>
        </form>

        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Brand name') }}</th>
                        <th>{{ __('Generic') }}</th>
                        <th>{{ __('Strength') }}</th>
                        <th>{{ __('Form') }}</th>
                        <th>{{ __('Company') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($medicines as $m)
                    <tr class="{{ $m->is_active ? '' : 'text-gray-400' }}">
                        <td class="font-medium">{{ $m->brand_name }} @unless($m->is_active)<span class="text-xs">({{ __('Inactive') }})</span>@endunless</td>
                        <td>{{ $m->generic?->name }}</td>
                        <td>{{ $m->strength }}</td>
                        <td>{{ $m->dosage_form }}</td>
                        <td>{{ $m->company?->name }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('medicines.edit', $m) }}" class="link">{{ __('Edit') }}</a>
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
