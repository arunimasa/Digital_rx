<x-app-layout :title="__('Prescriptions')">
    <x-slot name="header">
        <x-page-header :title="__('Prescriptions')">
            @if (auth()->user()->isDoctor())
                <x-slot name="actions"><x-btn :href="route('prescriptions.create')">+ {{ __('New prescription') }}</x-btn></x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 mb-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-sm">
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Rx no, patient ID, name or mobile') }}</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('From') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('To') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('Status') }}</label>
                <select name="status" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All') }}</option>
                    @unless (auth()->user()->hasRole('assistant'))
                        <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>{{ __('Draft') }}</option>
                    @endunless
                    <option value="final" @selected(($filters['status'] ?? '') === 'final')>{{ __('Final') }}</option>
                </select>
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('Doctor') }}</label>
                <select name="doctor_id" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($doctors as $d)
                        <option value="{{ $d->id }}" @selected(($filters['doctor_id'] ?? '') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Diagnosis contains') }}</label>
                <input type="text" name="diagnosis" value="{{ $filters['diagnosis'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Medicine (brand or generic)') }}</label>
                <input type="text" name="medicine" value="{{ $filters['medicine'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
            </div>
            <div class="lg:col-span-2 flex items-end gap-2">
                <x-btn>{{ __('Filter') }}</x-btn>
                <x-btn :href="route('prescriptions.index')" variant="secondary">{{ __('Reset') }}</x-btn>
            </div>
        </form>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">{{ __('Rx no') }}</th>
                        <th class="px-4 py-3">{{ __('Date') }}</th>
                        <th class="px-4 py-3">{{ __('Patient') }}</th>
                        <th class="px-4 py-3">{{ __('Diagnosis') }}</th>
                        <th class="px-4 py-3">{{ __('Medicines') }}</th>
                        <th class="px-4 py-3">{{ __('Doctor') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($prescriptions as $rx)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono whitespace-nowrap"><a href="{{ route('prescriptions.show', $rx) }}" class="text-indigo-700 hover:underline">{{ $rx->rx_number }}</a></td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $rx->visit_date->format('d M Y') }}</td>
                        <td class="px-4 py-2"><a href="{{ route('patients.show', $rx->patient_id) }}" class="hover:underline">{{ $rx->patient?->name }}</a>
                            <div class="text-xs text-gray-500 font-mono">{{ $rx->patient?->patient_code }}</div></td>
                        <td class="px-4 py-2 max-w-xs truncate">{{ $rx->diagnosis }}</td>
                        <td class="px-4 py-2">{{ $rx->medicines_count }}</td>
                        <td class="px-4 py-2">{{ $rx->doctor?->name }}</td>
                        <td class="px-4 py-2"><x-status-badge :status="$rx->status" /></td>
                        <td class="px-4 py-2 text-right whitespace-nowrap space-x-2">
                            @can('update', $rx)
                                <a href="{{ route('prescriptions.edit', $rx) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                            @endcan
                            @if ($rx->isFinal())
                                <a href="{{ route('prescriptions.print', $rx) }}" target="_blank" class="text-indigo-700 hover:underline">{{ __('Print') }}</a>
                            @else
                                <a href="{{ route('prescriptions.show', $rx) }}" class="text-indigo-700 hover:underline">{{ __('Open') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('No prescriptions found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $prescriptions->links() }}</div>
    </div>
</x-app-layout>
