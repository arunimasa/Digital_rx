@php($loc = app()->getLocale())
<x-app-layout :title="$rx->rx_number">
    <x-slot name="header">
        <x-page-header :title="__('Prescription') . ' ' . $rx->rx_number">
            <x-slot name="actions">
                <x-status-badge :status="$rx->status" class="text-sm" />
                @can('update', $rx)
                    <x-btn :href="route('prescriptions.edit', $rx)" variant="secondary">{{ __('Edit draft') }}</x-btn>
                @endcan
                <x-btn :href="route('prescriptions.print', [$rx, 'size' => 'A4'])" target="_blank" variant="secondary">{{ __('Print A4') }}</x-btn>
                <x-btn :href="route('prescriptions.print', [$rx, 'size' => 'A5'])" target="_blank" variant="secondary">{{ __('Print A5') }}</x-btn>
                <x-btn :href="route('prescriptions.pdf', $rx)" variant="secondary">{{ __('Download PDF') }}</x-btn>
                @if (auth()->user()->isDoctor())
                    <x-btn :href="route('prescriptions.create', ['repeat' => $rx->id])" variant="success">{{ __('Repeat Rx') }}</x-btn>
                @endif
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @if ($rx->isDraft())
            <div class="p-3 rounded-md bg-amber-50 border border-amber-300 text-amber-900 text-sm">{{ __('This is a draft. Finalise it to give it to the patient; drafts print with a DRAFT mark.') }}</div>
        @endif
        @if ($warnings)
            <div class="p-3 rounded-md bg-red-50 border border-red-200 text-red-800 text-sm">
                <div class="font-semibold">⚠ {{ __('Safety warnings') }}</div>
                <ul class="list-disc ms-5">@foreach ($warnings as $w)<li>{{ $w['message'] }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="bg-white shadow-sm sm:rounded-lg p-5 grid sm:grid-cols-4 gap-4 text-sm">
            <div class="sm:col-span-2"><div class="text-gray-500">{{ __('Patient') }}</div>
                <a href="{{ route('patients.show', $rx->patient_id) }}" class="font-semibold text-indigo-700 hover:underline">{{ $rx->patient->name }}</a>
                <span class="font-mono text-gray-500">{{ $rx->patient->patient_code }}</span>
                <div>{{ collect([$rx->patient->ageLabel($loc), $rx->patient->sexLabel($loc), $rx->patient->mobile])->filter()->implode(' · ') }}</div>
                @if ($rx->patient->allergy_list)<div class="text-red-700 font-semibold">{{ __('Allergies') }}: {{ $rx->patient->allergy_list }}</div>@endif
            </div>
            <div><div class="text-gray-500">{{ __('Visit date') }}</div><div>{{ $rx->visit_date->format('d M Y') }}</div></div>
            <div><div class="text-gray-500">{{ __('Doctor') }}</div><div>{{ $rx->doctor?->name }}</div></div>
            @if ($rx->copiedFrom)
                <div class="sm:col-span-4 text-xs text-gray-500">{{ __('Repeated from') }} <a class="underline" href="{{ route('prescriptions.show', $rx->copiedFrom) }}">{{ $rx->copiedFrom->rx_number }}</a></div>
            @endif
        </div>

        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-5 text-sm space-y-3">
                @if ($rx->complaints)<div><div class="font-semibold">{{ __('Chief complaints') }}</div><div class="whitespace-pre-line">{{ $rx->complaints }}</div></div>@endif
                @if ($rx->hasVitals())
                    <div><div class="font-semibold">{{ __('Vitals') }}</div>
                        <ul class="text-gray-700">
                            @if ($rx->bp_systolic)<li>{{ __('BP') }}: {{ $rx->bp_systolic }}/{{ $rx->bp_diastolic }} mmHg</li>@endif
                            @if ($rx->pulse)<li>{{ __('Pulse') }}: {{ $rx->pulse }}/min</li>@endif
                            @if ($rx->temperature)<li>{{ __('Temp') }}: {{ $rx->temperature }} °F</li>@endif
                            @if ($rx->weight)<li>{{ __('Weight') }}: {{ $rx->weight }} kg</li>@endif
                            @if ($rx->height)<li>{{ __('Height') }}: {{ $rx->height }} cm @if ($rx->bmi()) (BMI {{ $rx->bmi() }}) @endif</li>@endif
                            @if ($rx->spo2)<li>SpO₂: {{ $rx->spo2 }}%</li>@endif
                            @if ($rx->resp_rate)<li>{{ __('Resp. rate') }}: {{ $rx->resp_rate }}/min</li>@endif
                        </ul>
                    </div>
                @endif
                @if ($rx->diagnosis)<div><div class="font-semibold">{{ __('Diagnosis') }}</div><div class="whitespace-pre-line">{{ $rx->diagnosis }}</div></div>@endif
                @if ($rx->tests->isNotEmpty())<div><div class="font-semibold">{{ __('Investigations / tests') }}</div>
                    <ul class="list-disc ms-5">@foreach ($rx->tests as $t)<li>{{ $t->test_name }}</li>@endforeach</ul></div>@endif
            </div>
            <div class="md:col-span-2 bg-white shadow-sm sm:rounded-lg p-5 text-sm space-y-4">
                <div class="text-2xl font-serif font-bold text-indigo-800">℞</div>
                <ol class="list-decimal ms-5 space-y-2">
                    @forelse ($rx->medicines as $m)
                        <li><div class="font-semibold">{{ $m->label }} <span class="font-normal text-gray-500 text-xs">{{ $m->generic_name }}</span></div>
                            <div class="text-gray-700">{{ collect([$m->dose, $m->timing, $m->instruction, $m->duration])->filter()->implode(' — ') }}</div></li>
                    @empty
                        <li class="list-none text-gray-500">{{ __('No medicines.') }}</li>
                    @endforelse
                </ol>
                @if ($rx->advice)<div><div class="font-semibold">{{ __('Advice') }}</div><div class="whitespace-pre-line">{{ $rx->advice }}</div></div>@endif
                @if ($rx->next_visit_date)<div><span class="font-semibold">{{ __('Next visit') }}:</span> {{ $rx->next_visit_date->format('d M Y') }}</div>@endif
            </div>
        </div>

        @can('delete', $rx)
            <form method="POST" action="{{ route('prescriptions.destroy', $rx) }}" class="text-right" onsubmit="return confirm(@js(__('Delete this draft?')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">{{ __('Delete draft') }}</button>
            </form>
        @endcan
    </div>
</x-app-layout>
