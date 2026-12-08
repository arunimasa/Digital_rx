<x-app-layout :title="__('Patients')">
    <x-slot name="header">
        <x-page-header :title="__('Patients')">
            <x-slot name="actions"><x-btn :href="route('patients.create')">+ {{ __('New patient') }}</x-btn></x-slot>
        </x-page-header>
    </x-slot>

    <div >
        <form method="GET" class="mb-4 flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" autofocus
                   placeholder="{{ __('Search by patient ID, name or mobile') }}"
                   class="flex-1">
            <x-btn>{{ __('Search') }}</x-btn>
        </form>

        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Patient ID') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Age') }} / {{ __('Sex') }}</th>
                        <th>{{ __('Mobile') }}</th>
                        <th>{{ __('Allergies') }}</th>
                        <th>{{ __('Visits') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($patients as $p)
                    <tr @class(['bg-brand-50 shadow-[inset_4px_0_0_theme(colors.brand.600)]' => $p->currentVisit])>
                        <td class="tabular-nums">{{ $p->patient_code }}</td>
                        <td><a href="{{ route('patients.show', $p) }}" class="link">{{ $p->name }}</a>
                            @if ($p->currentVisit)<x-in-visit :appointment="$p->currentVisit" class="ml-2" />@endif</td>
                        <td>{{ $p->ageLabel(app()->getLocale()) }} · {{ $p->sexLabel(app()->getLocale()) }}</td>
                        <td>{{ $p->mobile }}</td>
                        <td class="text-red-700">{{ $p->allergy_list }}</td>
                        <td>{{ $p->prescriptions_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if (auth()->user()->isDoctor())
                                <a href="{{ route('prescriptions.create', ['patient' => $p->id]) }}" class="link">{{ __('Prescribe') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        {{ __('No patients found.') }}
                        <a href="{{ route('patients.create') }}" class="link">{{ __('Register a new patient') }}</a>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $patients->links() }}</div>
    </div>
</x-app-layout>
