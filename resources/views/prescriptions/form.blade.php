@php
    $src = session()->hasOldInput() ? old() : $data;
    $pid = $src['patient_id'] ?? $patient?->id;
    $p = $pid ? ($patient && $patient->id == $pid ? $patient : \App\Models\Patient::with('allergies')->find($pid)) : null;
    $loc = app()->getLocale();

    $config = [
        'mode'          => 'rx',
        'lang'          => $src['language'] ?? $lang,
        'rows'          => array_values(array_filter($src['medicines'] ?? [], fn ($r) => ! empty($r['medicine_id']) || trim($r['brand_name'] ?? '') !== '')),
        'tests'         => array_values(array_filter($src['tests'] ?? [], fn ($t) => trim((string) $t) !== '')),
        'patient'       => $p ? ['id' => $p->id, 'code' => $p->patient_code, 'name' => $p->name, 'mobile' => $p->mobile,
                                 'age' => $p->ageLabel($loc), 'sex' => $p->sexLabel($loc), 'allergies' => $p->allergy_list] : null,
        'complaints'    => $src['complaints'] ?? '',
        'diagnosis'     => $src['diagnosis'] ?? '',
        'advice'        => $src['advice'] ?? '',
        'visitDate'     => $src['visit_date'] ?? now()->toDateString(),
        'nextVisitDate' => $src['next_visit_date'] ?? '',
        'urls'          => [
            'medicines'     => route('medicines.search'),
            'patients'      => route('patients.search'),
            'safety'        => route('prescriptions.safety-check'),
            'templates'     => route('templates.show', '__ID__'),
            'templateStore' => route('templates.store'),
        ],
        'text' => ['templateNameRequired' => __('Enter a template name.')],
    ];
    $input = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm';
    $title = $rx->exists ? __('Edit draft') . ' · ' . $rx->rx_number : __('New prescription');
@endphp

<x-app-layout :title="$title">
    <x-slot name="header">
        <x-page-header :title="$title">
            @if (! empty($src['copied_from_id']))
                <x-slot name="actions"><span class="text-sm text-emerald-700">{{ __('Repeating an earlier prescription. Check doses before saving.') }}</span></x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <form method="POST" action="{{ $rx->exists ? route('prescriptions.update', $rx) : route('prescriptions.store') }}"
          x-data="rxForm(@js($config))" class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @csrf
        @if ($rx->exists) @method('PUT') @endif
        <input type="hidden" name="patient_id" :value="patient?.id ?? ''">
        <input type="hidden" name="copied_from_id" value="{{ $src['copied_from_id'] ?? '' }}">
        @include('prescriptions._datalists')

        @if ($needsProfile)
            <div class="p-3 rounded-md bg-yellow-50 border border-yellow-300 text-yellow-900 text-sm">
                {{ __('You can save drafts, but you must complete your doctor profile before finalising.') }}
                <a href="{{ route('doctor-profile.edit') }}" class="underline font-semibold">{{ __('Complete it now') }}</a>
            </div>
        @endif

        {{-- Patient + visit --}}
        <div class="bg-white shadow-sm sm:rounded-lg p-4 grid md:grid-cols-12 gap-4 items-start">
            <div class="md:col-span-6 relative">
                <div class="text-xs font-semibold text-gray-500 mb-1">{{ __('Patient') }} *</div>
                <template x-if="patient">
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <span class="text-lg font-semibold" x-text="patient.name"></span>
                        <span class="font-mono text-sm text-gray-500" x-text="patient.code"></span>
                        <span class="text-sm text-gray-600" x-text="[patient.age, patient.sex, patient.mobile].filter(Boolean).join(' · ')"></span>
                        @unless ($rx->exists)
                            <button type="button" class="text-xs text-indigo-700 underline" @click="patient = null; $nextTick(() => $refs.patientSearch.focus())">{{ __('Change') }}</button>
                        @endunless
                        <div class="w-full text-sm" x-show="patient.allergies">
                            <span class="font-semibold text-red-700">⚠ {{ __('Allergies') }}:</span> <span class="text-red-700" x-text="patient.allergies"></span>
                        </div>
                    </div>
                </template>
                <div x-show="!patient">
                    <input type="search" x-ref="patientSearch" x-model="patientQuery" @input="searchPatients()" @focus="patientOpen = true" @blur="setTimeout(() => patientOpen = false, 150)"
                           class="w-full border-gray-300 rounded-md shadow-sm" placeholder="{{ __('Search by patient ID, name or mobile') }}" autocomplete="off">
                    <ul x-show="patientOpen && patientResults.length" x-cloak class="absolute z-30 mt-1 w-full bg-white border rounded-md shadow-lg text-sm max-h-72 overflow-auto">
                        <template x-for="pr in patientResults" :key="pr.id">
                            <li @mousedown.prevent="pickPatient(pr)" class="px-3 py-2 hover:bg-indigo-50 cursor-pointer">
                                <span class="font-medium" x-text="pr.name"></span>
                                <span class="text-gray-500 font-mono" x-text="pr.code"></span>
                                <span class="text-gray-500" x-text="[pr.age, pr.sex, pr.mobile].filter(Boolean).join(' · ')"></span>
                            </li>
                        </template>
                    </ul>
                    <a href="{{ route('patients.create') }}" class="text-xs text-indigo-700 underline">+ {{ __('Register a new patient') }}</a>
                </div>
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-semibold text-gray-500">{{ __('Visit date') }}</label>
                <input type="date" name="visit_date" x-model="visitDate" class="{{ $input }}" required>
            </div>
            <div class="md:col-span-2">
                <div class="text-xs font-semibold text-gray-500">{{ __('Print language') }}</div>
                <div class="mt-2 flex gap-3 text-sm">
                    <label class="inline-flex items-center gap-1"><input type="radio" name="language" value="bn" x-model="lang"> বাংলা</label>
                    <label class="inline-flex items-center gap-1"><input type="radio" name="language" value="en" x-model="lang"> English</label>
                </div>
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-semibold text-gray-500">{{ __('Apply template') }}</label>
                <select x-model="templateId" @change="applyTemplate()" class="{{ $input }}">
                    <option value="">{{ __('— choose —') }}</option>
                    @foreach ($templates as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}{{ $t->doctor_id !== auth()->id() ? ' (' . __('shared') . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            {{-- Clinical notes (RX-10) --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4 space-y-4">
                <div>
                    <label class="text-sm font-semibold text-gray-700">{{ __('Chief complaints') }}</label>
                    <textarea name="complaints" x-model="complaints" rows="3" class="{{ $input }}"></textarea>
                </div>

                <div>
                    <div class="text-sm font-semibold text-gray-700">{{ __('Vitals') }}</div>
                    <div class="mt-1 grid grid-cols-2 gap-2 text-sm">
                        <div class="col-span-2">
                            <label class="text-xs text-gray-500">{{ __('BP') }} (mmHg)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" name="bp_systolic" value="{{ $src['bp_systolic'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <span>/</span>
                                <input type="number" name="bp_diastolic" value="{{ $src['bp_diastolic'] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            </div>
                        </div>
                        @foreach ([
                            ['pulse', __('Pulse') . ' (/min)', '1'],
                            ['temperature', __('Temp') . ' (°F)', '0.1'],
                            ['weight', __('Weight') . ' (kg)', '0.1'],
                            ['height', __('Height') . ' (cm)', '0.1'],
                            ['spo2', 'SpO₂ (%)', '1'],
                            ['resp_rate', __('Resp. rate') . ' (/min)', '1'],
                        ] as [$name, $label, $step])
                            <div>
                                <label class="text-xs text-gray-500">{{ $label }}</label>
                                <input type="number" step="{{ $step }}" name="{{ $name }}" value="{{ $src[$name] ?? '' }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="text-sm font-semibold text-gray-700">{{ __('Diagnosis') }}</label>
                    <textarea name="diagnosis" x-model="diagnosis" rows="2" class="{{ $input }}"></textarea>
                </div>

                <div>
                    <div class="text-sm font-semibold text-gray-700">{{ __('Investigations / tests') }}</div>
                    <template x-for="(t, i) in tests" :key="t.key">
                        <div class="mt-1 flex gap-1">
                            <input type="text" :name="`tests[${i}]`" x-model="t.name" list="dl-tests" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            <button type="button" @click="removeTest(i)" class="text-gray-400 hover:text-red-600 px-1">✕</button>
                        </div>
                    </template>
                    <button type="button" @click="addTest()" class="mt-1 text-sm text-indigo-700 hover:underline">+ {{ __('Add test') }}</button>
                    <div class="mt-2 flex flex-wrap gap-1">
                        @foreach (array_slice($testList, 0, 10) as $t)
                            <button type="button" @click="addTest(@js($t))" class="px-2 py-0.5 rounded-full bg-gray-100 hover:bg-indigo-100 text-xs">{{ $t }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Rx --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-2xl font-serif font-bold text-indigo-800">℞</h3>
                        <span class="text-xs text-gray-500">{{ __('↑ ↓ and Enter pick a medicine; Tab moves to the next box.') }}</span>
                    </div>

                    {{-- RX-13 warnings --}}
                    <div x-show="warnings.length" x-cloak class="mb-3 rounded-md border p-3 text-sm"
                         :class="hasAllergyWarning() ? 'border-red-300 bg-red-50 text-red-800' : 'border-amber-300 bg-amber-50 text-amber-900'">
                        <div class="font-semibold">⚠ {{ __('Safety warnings') }}</div>
                        <ul class="list-disc ms-5">
                            <template x-for="w in warnings"><li x-text="w.message"></li></template>
                        </ul>
                    </div>

                    @include('prescriptions._medicines')
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-4 grid md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="text-sm font-semibold text-gray-700">{{ __('Advice') }}</label>
                        <textarea name="advice" x-model="advice" rows="4" class="{{ $input }}" placeholder="{{ __('One advice per line') }}"></textarea>
                        @foreach (['bn', 'en'] as $l)
                            <div class="mt-2 flex flex-wrap gap-1" x-show="lang === '{{ $l }}'">
                                @foreach ($advice[$l] as $a)
                                    <button type="button" @click="addAdvice(@js($a))" class="px-2 py-0.5 rounded-full bg-gray-100 hover:bg-indigo-100 text-xs">+ {{ $a }}</button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">{{ __('Next visit') }}</label>
                        <input type="date" name="next_visit_date" x-model="nextVisitDate" :min="visitDate" class="{{ $input }}">
                        <div class="mt-2 flex flex-wrap gap-1 text-xs">
                            @foreach ([3 => __(':n days', ['n' => \App\Support\Fmt::num(3, $loc)]), 7 => __(':n days', ['n' => \App\Support\Fmt::num(7, $loc)]), 14 => __(':n days', ['n' => \App\Support\Fmt::num(14, $loc)]), 30 => __('1 month'), 90 => __('3 months')] as $d => $label)
                                <button type="button" @click="followUpIn({{ $d }})" class="px-2 py-0.5 rounded-full bg-gray-100 hover:bg-indigo-100">{{ $label }}</button>
                            @endforeach
                            <button type="button" @click="nextVisitDate = ''" class="px-2 py-0.5 text-gray-500 underline">{{ __('Clear') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-20 bg-white/95 backdrop-blur border-t shadow-sm sm:rounded-lg p-3 flex flex-wrap items-center gap-3">
            <label x-show="warnings.length" x-cloak class="inline-flex items-center gap-2 text-sm font-medium text-red-700">
                <input type="checkbox" name="acknowledge_warnings" value="1" class="rounded border-red-400"> {{ __('I have reviewed the warnings') }}
            </label>
            <div class="flex-1"></div>

            <div x-data="{ show: false }" class="relative">
                <button type="button" @click="show = !show" class="text-sm text-indigo-700 underline">{{ __('Save as template') }}</button>
                <div x-show="show" x-cloak @click.outside="show = false" class="absolute bottom-8 right-0 w-72 bg-white border rounded-md shadow-lg p-3 space-y-2">
                    <input type="text" x-model="templateName" class="w-full border-gray-300 rounded-md text-sm" placeholder="{{ __('Template name, e.g. Fever (adult)') }}">
                    <label class="flex items-center gap-2 text-xs"><input type="checkbox" x-model="templateShared"> {{ __('Share with other doctors') }}</label>
                    <button type="button" @click="saveAsTemplate()" class="w-full rounded-md bg-gray-800 text-white text-sm py-1.5">{{ __('Save template') }}</button>
                    <p class="text-xs text-gray-600" x-text="templateMsg"></p>
                </div>
            </div>

            <x-btn name="action" value="draft" variant="secondary">{{ __('Save draft') }}</x-btn>
            <x-btn name="action" value="final" variant="success" :onclick="'return confirm(' . \Illuminate\Support\Js::from(__('Finalise this prescription? It cannot be edited afterwards.')) . ')'">{{ __('Finalise') }}</x-btn>
        </div>
    </form>
</x-app-layout>
