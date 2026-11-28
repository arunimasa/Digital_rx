<x-app-layout :title="__('Patients')">
    <x-slot name="header">
        <x-page-header :title="__('Patients')">
            <x-slot name="actions"><x-btn :href="route('patients.create')">+ {{ __('New patient') }}</x-btn></x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" autofocus
                   placeholder="{{ __('Search by patient ID, name or mobile') }}"
                   class="flex-1 border-gray-300 rounded-md shadow-sm">
            <x-btn>{{ __('Search') }}</x-btn>
        </form>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">{{ __('Patient ID') }}</th>
                        <th class="px-4 py-3">{{ __('Name') }}</th>
                        <th class="px-4 py-3">{{ __('Age') }} / {{ __('Sex') }}</th>
                        <th class="px-4 py-3">{{ __('Mobile') }}</th>
                        <th class="px-4 py-3">{{ __('Allergies') }}</th>
                        <th class="px-4 py-3">{{ __('Visits') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($patients as $p)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono">{{ $p->patient_code }}</td>
                        <td class="px-4 py-2"><a href="{{ route('patients.show', $p) }}" class="text-indigo-700 font-medium hover:underline">{{ $p->name }}</a></td>
                        <td class="px-4 py-2">{{ $p->ageLabel(app()->getLocale()) }} · {{ $p->sexLabel(app()->getLocale()) }}</td>
                        <td class="px-4 py-2">{{ $p->mobile }}</td>
                        <td class="px-4 py-2 text-red-700">{{ $p->allergy_list }}</td>
                        <td class="px-4 py-2">{{ $p->prescriptions_count }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            @if (auth()->user()->isDoctor())
                                <a href="{{ route('prescriptions.create', ['patient' => $p->id]) }}" class="text-emerald-700 font-medium hover:underline">{{ __('Prescribe') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        {{ __('No patients found.') }}
                        <a href="{{ route('patients.create') }}" class="text-indigo-700 underline">{{ __('Register a new patient') }}</a>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $patients->links() }}</div>
    </div>
</x-app-layout>
