@php($loc = app()->getLocale())
<x-app-layout :title="$patient->name">
    <x-slot name="header">
        <x-page-header :title="$patient->name">
            <x-slot name="actions">
                <x-btn :href="route('patients.edit', $patient)" variant="secondary">{{ __('Edit') }}</x-btn>
                @if (auth()->user()->isDoctor())
                    <x-btn :href="route('prescriptions.create', ['patient' => $patient->id])" variant="success">+ {{ __('New prescription') }}</x-btn>
                @endif
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="space-y-6">
        @if ($patient->currentVisit)
            <div class="flex flex-wrap items-center gap-3 rounded-panel border border-brand-300 bg-brand-50 px-4 py-3" role="status">
                <x-in-visit :appointment="$patient->currentVisit" class="!text-sm" />
                <span class="text-sm text-brand-900">{{ __('Serial :n is with the doctor now.', ['n' => \App\Support\Fmt::num($patient->currentVisit->serial_no, $loc)]) }}</span>
            </div>
        @endif
        <div class="panel p-5 grid sm:grid-cols-3 lg:grid-cols-6 gap-4 text-sm">
            <div><div class="text-gray-500">{{ __('Patient ID') }}</div><div class="tabular-nums font-semibold">{{ $patient->patient_code }}</div></div>
            <div><div class="text-gray-500">{{ __('Age') }}</div><div>{{ $patient->ageLabel($loc) ?: '—' }}</div></div>
            <div><div class="text-gray-500">{{ __('Sex') }}</div><div>{{ $patient->sexLabel($loc) }}</div></div>
            <div><div class="text-gray-500">{{ __('Mobile') }}</div><div>{{ $patient->mobile ?: '—' }}</div></div>
            <div class="lg:col-span-2"><div class="text-gray-500">{{ __('Allergies') }}</div>
                <div class="{{ $patient->allergies->isNotEmpty() ? 'text-red-700 font-semibold' : '' }}">{{ $patient->allergy_list ?: __('None known') }}</div></div>
            @if ($patient->address)
                <div class="sm:col-span-3 lg:col-span-6"><div class="text-gray-500">{{ __('Address') }}</div><div>{{ $patient->address }}</div></div>
            @endif
        </div>

        <section>
            <h3 class="font-semibold text-gray-800 mb-3">{{ __('Prescription history') }} ({{ $prescriptions->total() }})</h3>
            <div class="space-y-3">
                @forelse ($prescriptions as $rx)
                    <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }" class="panel">
                        <button type="button" @click="open = !open" class="w-full px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-left text-sm">
                            <span class="font-semibold">{{ $rx->visit_date->format('d M Y') }}</span>
                            <span class="tabular-nums text-gray-500">{{ $rx->rx_number }}</span>
                            <x-status-badge :status="$rx->status" />
                            <span class="text-gray-600 truncate flex-1">{{ \Illuminate\Support\Str::limit($rx->diagnosisText(), 80) }}</span>
                            <span class="text-gray-500">{{ $rx->doctor?->name }}</span>
                            <span class="text-gray-400" x-text="open ? '▲' : '▼'"></span>
                        </button>
                        <div x-show="open" x-cloak class="border-t px-4 py-3 grid md:grid-cols-3 gap-4 text-sm">
                            <div class="space-y-2">
                                @if ($rx->complaints)<div><span class="text-gray-500">{{ __('Complaints') }}:</span> {{ $rx->complaints }}</div>@endif
                                @foreach ($rx->vitals->sortBy(fn ($v) => $v->vital?->sort_order) as $v)
                                    <div><span class="text-gray-500">{{ $v->vital?->name() }}:</span> {{ $v->value }} {{ $v->vital?->unit }}</div>
                                @endforeach
                                @if ($rx->diagnosisText())<div><span class="text-gray-500">{{ __('Diagnosis') }}:</span> {{ $rx->diagnosisText() }}</div>@endif
                                @if ($rx->tests->isNotEmpty())<div><span class="text-gray-500">{{ __('Tests') }}:</span> {{ $rx->tests->pluck('name')->implode(', ') }}</div>@endif
                            </div>
                            <div class="md:col-span-2">
                                <ol class="list-decimal ms-5 space-y-1">
                                    @foreach ($rx->medicines as $m)
                                        <li><span class="font-medium">{{ $m->label }}</span>
                                            <span class="text-gray-600">— {{ collect([$m->dose, $m->timing, $m->instruction, $m->duration])->filter()->implode(' · ') }}</span></li>
                                    @endforeach
                                </ol>
                                <div class="mt-3 flex flex-wrap gap-3">
                                    <a href="{{ route('prescriptions.show', $rx) }}" class="link">{{ __('Open') }}</a>
                                    @if ($rx->isFinal())
                                        <a href="{{ route('prescriptions.print', $rx) }}" target="_blank" class="link">{{ __('Print') }}</a>
                                    @endif
                                    @if (auth()->user()->isDoctor())
                                        <a href="{{ route('prescriptions.create', ['repeat' => $rx->id]) }}" class="link">{{ __('Repeat this Rx') }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="panel p-6 text-center text-gray-500 text-sm">{{ __('No prescriptions yet.') }}</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $prescriptions->links() }}</div>
        </section>
    </div>
</x-app-layout>
