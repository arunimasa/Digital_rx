<x-app-layout :title="__('Prescriptions')">
    <x-slot name="header">
        <x-page-header :title="__('Prescriptions')">
            @if (auth()->user()->isDoctor())
                <x-slot name="actions"><x-btn :href="route('prescriptions.create')">+ {{ __('New prescription') }}</x-btn></x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <div >
        <form method="GET" class="panel p-4 mb-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-sm">
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Rx no, patient ID, name or mobile') }}</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="w-full text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('From') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('To') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full text-sm">
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('Status') }}</label>
                <select name="status" class="w-full text-sm">
                    <option value="">{{ __('All') }}</option>
                    @unless (auth()->user()->hasRole('assistant'))
                        <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>{{ __('Draft') }}</option>
                    @endunless
                    <option value="final" @selected(($filters['status'] ?? '') === 'final')>{{ __('Final') }}</option>
                </select>
            </div>
            <div>
                <label class="text-xs text-gray-500">{{ __('Doctor') }}</label>
                <select name="doctor_id" class="w-full text-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($doctors as $d)
                        <option value="{{ $d->id }}" @selected(($filters['doctor_id'] ?? '') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Diagnosis contains') }}</label>
                <input type="text" name="diagnosis" value="{{ $filters['diagnosis'] ?? '' }}" class="w-full text-sm">
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs text-gray-500">{{ __('Medicine (brand or generic)') }}</label>
                <input type="text" name="medicine" value="{{ $filters['medicine'] ?? '' }}" class="w-full text-sm">
            </div>
            <div class="lg:col-span-2 flex items-end gap-2">
                <x-btn>{{ __('Filter') }}</x-btn>
                <x-btn :href="route('prescriptions.index')" variant="secondary">{{ __('Reset') }}</x-btn>
            </div>
        </form>

        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Rx no') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Patient') }}</th>
                        <th>{{ __('Diagnosis') }}</th>
                        <th>{{ __('Medicines') }}</th>
                        <th>{{ __('Doctor') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($prescriptions as $rx)
                    <tr>
                        <td class="tabular-nums whitespace-nowrap"><a href="{{ route('prescriptions.show', $rx) }}" class="link">{{ $rx->rx_number }}</a></td>
                        <td class="whitespace-nowrap">{{ $rx->visit_date->format('d M Y') }}</td>
                        <td><a href="{{ route('patients.show', $rx->patient_id) }}" class="hover:underline">{{ $rx->patient?->name }}</a>
                            <div class="text-xs text-gray-500 tabular-nums">{{ $rx->patient?->patient_code }}</div></td>
                        <td class="max-w-xs truncate">{{ $rx->diagnosisText() }}</td>
                        <td>{{ $rx->medicines_count }}</td>
                        <td>{{ $rx->doctor?->name }}</td>
                        <td><x-status-badge :status="$rx->status" /></td>
                        <td class="text-right whitespace-nowrap space-x-2">
                            @can('update', $rx)
                                <a href="{{ route('prescriptions.edit', $rx) }}" class="link">{{ __('Edit') }}</a>
                            @endcan
                            @if ($rx->isFinal())
                                <a href="{{ route('prescriptions.print', $rx) }}" target="_blank" class="link">{{ __('Print') }}</a>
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
