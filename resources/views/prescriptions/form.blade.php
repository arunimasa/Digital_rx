@php
    $src = session()->hasOldInput() ? old() : $data;
    $pid = $src['patient_id'] ?? $patient?->id;
    $p = $pid ? ($patient && $patient->id == $pid ? $patient : \App\Models\Patient::with('allergies')->find($pid)) : null;
    $loc = app()->getLocale();
    $ids = fn ($list) => array_values(array_map('intval', array_filter((array) ($list ?? []))));

    $config = [
        'lang'       => $src['language'] ?? $lang,
        'locale'     => $loc,
        'rows'       => array_values(array_filter($src['medicines'] ?? [], fn ($r) => ! empty($r['medicine_id']) || trim($r['brand_name'] ?? '') !== '')),
        'patient'    => $p ? ['id' => $p->id, 'code' => $p->patient_code, 'name' => $p->name, 'mobile' => $p->mobile,
                              'age' => $p->ageLabel($loc), 'sex' => $p->sexLabel($loc), 'allergies' => $p->allergy_list] : null,
        'complaints' => $src['complaints'] ?? '',
        'diagnosis'  => $src['diagnosis'] ?? '',
        'visitDate'  => $src['visit_date'] ?? now()->toDateString(),
        'vitals'     => (object) array_filter((array) ($src['vitals'] ?? []), fn ($v) => $v !== null && $v !== ''),
        'followUps'  => array_values($src['follow_ups'] ?? []),
        'hospitalId' => $src['hospital_id'] ?? null,
        'clinicId'   => $src['clinic_id'] ?? null,
        'clinics'    => $clinics,
        'vitalDefs'  => $vitalDefs,
        'options'    => ['diagnoses' => $diagnosisOptions, 'tests' => $testOptions, 'advices' => $adviceOptions],
        'chosen'     => ['diagnoses' => $ids($src['diagnoses'] ?? []), 'tests' => $ids($src['tests'] ?? []), 'advices' => $ids($src['advices'] ?? [])],
        'urls'       => [
            'medicines' => route('medicines.search'),
            'patients'  => route('patients.search'),
            'safety'    => route('prescriptions.safety-check'),
            'suggest'   => route('prescriptions.suggest', '__ID__'),
            'quick'     => collect(['diagnoses', 'tests', 'advices'])->mapWithKeys(fn ($k) => [$k => route('lists.quick-store', $k)]),
        ],
        'text'       => ['addFailed' => __('Could not add it. Check the name and try again.')],
    ];
    $title = $rx->exists ? __('Edit draft') . ' · ' . $rx->rx_number : __('New prescription');
@endphp

<x-app-layout :title="$title">
    <x-slot name="header">
        <x-page-header :title="$title">
            @if (! empty($src['copied_from_id']))
                <x-slot name="actions"><span class="pill pill-amber">{{ __('Repeating an earlier prescription. Check doses before saving.') }}</span></x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <form method="POST" action="{{ $rx->exists ? route('prescriptions.update', $rx) : route('prescriptions.store') }}"
          x-data="rxForm(@js($config))" class="space-y-5">
        @csrf
        @if ($rx->exists) @method('PUT') @endif
        <input type="hidden" name="patient_id" :value="patient?.id ?? ''">
        <input type="hidden" name="copied_from_id" value="{{ $src['copied_from_id'] ?? '' }}">
        <input type="hidden" name="appointment_id" value="{{ $src['appointment_id'] ?? '' }}">
        @include('prescriptions._datalists')

        @if ($needsProfile)
            <div class="flex flex-wrap items-center gap-2 rounded-panel border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ __('You can save drafts, but you must complete your doctor profile before finalising.') }}
                <a href="{{ route('doctor-profile.edit') }}" class="font-semibold underline">{{ __('Complete it now') }}</a>
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-panel border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc ms-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Patient, place and visit --}}
        <section class="panel grid items-start gap-4 p-4 md:grid-cols-12">
            <div class="relative md:col-span-5">
                <div class="field-label">{{ __('Patient') }} *</div>
                <template x-if="patient">
                    <div>
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="text-xl font-semibold" style="font-stretch:108%" x-text="patient.name"></span>
                            <span class="tabular-nums text-sm text-gray-500" x-text="patient.code"></span>
                            @unless ($rx->exists || ! empty($src['appointment_id']))
                                <button type="button" class="text-xs link" @click="patient = null; $nextTick(() => $refs.patientSearch.focus())">{{ __('Change') }}</button>
                            @endunless
                        </div>
                        <div class="text-sm text-gray-600" x-text="[patient.age, patient.sex, patient.mobile].filter(Boolean).join(', ')"></div>
                        <div class="mt-1.5 inline-flex items-center gap-1.5 rounded-md bg-red-50 px-2 py-1 text-sm text-red-800 ring-1 ring-red-200" x-show="patient.allergies">
                            <span class="font-semibold">{{ __('Allergies') }}:</span> <span x-text="patient.allergies"></span>
                        </div>
                    </div>
                </template>
                <div x-show="!patient">
                    <input type="search" x-ref="patientSearch" x-model="patientQuery" @input="searchPatients()" @focus="patientOpen = true" @blur="setTimeout(() => patientOpen = false, 150)"
                           class="w-full" placeholder="{{ __('Search by patient ID, name or mobile') }}" autocomplete="off">
                    <ul x-show="patientOpen && patientResults.length" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-md border border-gray-200 bg-white text-sm shadow-lg">
                        <template x-for="pr in patientResults" :key="pr.id">
                            <li @mousedown.prevent="pickPatient(pr)" class="cursor-pointer px-3 py-2 hover:bg-brand-50">
                                <span class="font-medium" x-text="pr.name"></span>
                                <span class="tabular-nums text-gray-500" x-text="pr.code"></span>
                                <span class="text-gray-500" x-text="[pr.age, pr.sex, pr.mobile].filter(Boolean).join(', ')"></span>
                            </li>
                        </template>
                    </ul>
                    <a href="{{ route('patients.create') }}" class="mt-1 inline-block text-xs link">+ {{ __('Register a new patient') }}</a>
                </div>
                @if (! empty($src['appointment_id']))
                    <div class="mt-2"><span class="pill pill-green">{{ __('From today\'s appointments') }}</span></div>
                @endif
            </div>
            <div class="md:col-span-2">
                <label class="field-label" for="hospital_id">{{ __('Hospital') }}</label>
                <select id="hospital_id" name="hospital_id" x-model="hospitalId" @change="onHospital()" class="w-full text-sm">
                    <option value="">—</option>
                    @foreach ($hospitals as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="field-label" for="clinic_id">{{ __('Clinic / chamber') }}</label>
                <select id="clinic_id" name="clinic_id" x-model="clinicId" @change="onClinic()" class="w-full text-sm">
                    <option value="">—</option>
                    <template x-for="c in clinicsFor()" :key="c.id"><option :value="String(c.id)" x-text="c.name" :selected="String(c.id) === clinicId"></option></template>
                </select>
            </div>
            <div class="md:col-span-3 grid grid-cols-2 gap-3">
                <div>
                    <label class="field-label" for="visit_date">{{ __('Visit date') }}</label>
                    <input type="date" id="visit_date" name="visit_date" x-model="visitDate" class="w-full text-sm" required>
                </div>
                <div>
                    <div class="field-label">{{ __('Print language') }}</div>
                    <div class="inline-flex rounded-md border border-gray-300 bg-white p-0.5 text-sm" role="radiogroup">
                        @foreach (['bn' => 'বাংলা', 'en' => 'EN'] as $code => $label)
                            <label class="cursor-pointer rounded px-2.5 py-1" :class="lang === '{{ $code }}' ? 'bg-brand-600 text-white' : 'text-gray-700 hover:bg-gray-100'">
                                <input type="radio" name="language" value="{{ $code }}" x-model="lang" class="sr-only"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,23rem)_minmax(0,1fr)]">
            {{-- Left column of the pad: history and findings --}}
            <section class="panel divide-y divide-gray-100">
                <div class="space-y-2 p-4">
                    <label class="pad-label" for="complaints">{{ __('Chief complaints') }}</label>
                    <textarea id="complaints" name="complaints" x-model="complaints" rows="3" class="w-full text-sm"
                              placeholder="{{ __('e.g. Fever for 3 days with headache') }}"></textarea>
                </div>

                <div class="p-4">
                    <div class="mb-2 flex items-baseline justify-between">
                        <span class="pad-label">{{ __('On examination') }}</span>
                        <span class="text-xs text-gray-500" x-show="bmi()" x-cloak>BMI <span class="tabular-nums" x-text="num(bmi())"></span></span>
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-2 text-sm">
                        @foreach ($vitalDefs as $v)
                            <div @class(['col-span-2' => $v['kind'] === 'text'])>
                                <label class="text-xs text-gray-500" for="vital-{{ $v['id'] }}">
                                    {{ $loc === 'bn' && $v['name_bn'] ? $v['name_bn'] : $v['name_en'] }}@if ($v['unit']) ({{ $v['unit'] }})@endif
                                </label>
                                <input id="vital-{{ $v['id'] }}" name="vitals[{{ $v['id'] }}]" x-model="vitals[{{ $v['id'] }}]"
                                       @if ($v['kind'] === 'number') inputmode="decimal" @endif
                                       placeholder="{{ $v['kind'] === 'bp' ? '120/80' : '' }}" class="w-full text-sm" autocomplete="off">
                                <x-input-error :messages="$errors->get('vitals.' . $v['id'])" />
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2 p-4">
                    <div class="pad-label">{{ __('Diagnosis') }}</div>
                    @include('prescriptions._picker', ['kind' => 'diagnoses'])
                    <p class="field-hint !mt-1">{{ __('The first one is the main diagnosis.') }}</p>
                    <textarea name="diagnosis" x-model="diagnosis" rows="2" class="w-full text-sm" placeholder="{{ __('Notes (optional): stage, severity, provisional…') }}"></textarea>
                </div>

                <div class="space-y-2 p-4">
                    <div class="pad-label">{{ __('Investigations / tests') }}</div>
                    @include('prescriptions._picker', ['kind' => 'tests'])
                </div>
            </section>

            {{-- Right column: the usual treatment, then the Rx --}}
            <div class="min-w-0 space-y-5">
                <template x-if="suggestion && !suggestionHidden">
                    <section class="overflow-hidden rounded-panel border border-brand-300 bg-brand-50" aria-live="polite">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-gray-900">
                                    {{ __('Your usual treatment for') }} <span x-text="suggestion.diagnosis.name"></span>
                                </div>
                                <div class="text-xs text-brand-900" x-text="'{{ __('From your last') }} ' + num(suggestion.based_on) + ' {{ __('prescriptions with this main diagnosis.') }}'"></div>
                            </div>
                            <a class="text-sm link" target="_blank" :href="'{{ route('templates.show', '__ID__') }}'.replace('__ID__', suggestion.diagnosis.id)">{{ __('History') }}</a>
                            <button type="button" class="text-sm link" @click="suggestOpen = !suggestOpen" x-text="suggestOpen ? '{{ __('Hide') }}' : '{{ __('Preview') }}'"></button>
                            <x-btn type="button" size="sm" x-on:click="applySuggestion()">{{ __('Apply') }}</x-btn>
                            <button type="button" class="px-1 text-gray-500 hover:text-gray-800" @click="suggestionHidden = true" aria-label="{{ __('Not now') }}" title="{{ __('Not now') }}">✕</button>
                        </div>
                        <div x-show="suggestOpen" x-cloak class="grid gap-4 border-t border-brand-200 bg-white p-4 text-sm md:grid-cols-3">
                            <div class="md:col-span-2">
                                <div class="mb-1 text-xs font-semibold text-gray-600">{{ __('Medicines') }}</div>
                                <p x-show="!suggestion.medicines.length" class="text-gray-500">{{ __('No medicine is used often enough to include.') }}</p>
                                <ol class="space-y-1">
                                    <template x-for="m in suggestion.medicines">
                                        <li class="flex justify-between gap-3"><span><span class="font-medium" x-text="m.label"></span> <span class="text-gray-600" x-text="[m.dose, m.timing, m.duration].filter(Boolean).join(' — ')"></span></span>
                                            <span class="shrink-0 tabular-nums text-xs text-gray-500" x-text="num(m.usage) + '%'"></span></li>
                                    </template>
                                </ol>
                            </div>
                            <div class="space-y-2">
                                <div x-show="suggestion.tests.length"><div class="mb-1 text-xs font-semibold text-gray-600">{{ __('Tests') }}</div>
                                    <div class="text-gray-800" x-text="suggestion.tests.map(t => t.name).join(', ')"></div></div>
                                <div x-show="suggestion.advices.length"><div class="mb-1 text-xs font-semibold text-gray-600">{{ __('Advice') }}</div>
                                    <ul class="list-disc ms-4 text-gray-800"><template x-for="a in suggestion.advices"><li x-text="a.text"></li></template></ul></div>
                            </div>
                        </div>
                    </section>
                </template>

                <section class="rx-pad">
                    <span class="rx-mark absolute left-2.5 top-3" aria-hidden="true">℞</span>
                    <div class="py-4 pl-[4.5rem] pr-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="section-title">{{ __('Medicines') }}</h2>
                            <div class="flex items-center gap-3">
                                <span x-show="appliedNote" x-cloak class="pill pill-green">{{ __('Filled from your usual treatment') }}: <span x-text="appliedNote"></span></span>
                                <span class="hidden text-xs text-gray-500 xl:inline">{{ __('Pick from the list with ↑ ↓ and Enter.') }}</span>
                            </div>
                        </div>

                        {{-- RX-13 warnings --}}
                        <div x-show="warnings.length" x-cloak class="mb-3 rounded-md border p-3 text-sm" role="alert"
                             :class="hasAllergyWarning() ? 'border-red-300 bg-red-50 text-red-800' : 'border-amber-300 bg-amber-50 text-amber-900'">
                            <div class="font-semibold">{{ __('Safety warnings') }}</div>
                            <ul class="list-disc ms-5">
                                <template x-for="w in warnings"><li x-text="w.message"></li></template>
                            </ul>
                        </div>

                        @include('prescriptions._medicines')
                    </div>

                    <div class="grid gap-5 border-t border-gray-200 py-4 pl-[4.5rem] pr-4 md:grid-cols-5">
                        <div class="md:col-span-3">
                            <div class="pad-label mb-1">{{ __('Advice') }}</div>
                            @include('prescriptions._picker', ['kind' => 'advices'])
                            <p class="field-hint">{{ __('Only advice in the print language is offered.') }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <div class="pad-label mb-1">{{ __('Next visits') }}</div>
                            <div class="space-y-2">
                                <template x-for="(f, i) in followUps" :key="f.key">
                                    <div class="flex items-start gap-1.5">
                                        <div class="grid flex-1 gap-1">
                                            <input type="date" :name="`follow_ups[${i}][visit_date]`" x-model="f.visit_date" :min="visitDate" class="w-full text-sm" aria-label="{{ __('Date') }}">
                                            <input type="text" :name="`follow_ups[${i}][note]`" x-model="f.note" maxlength="191" class="pad-input" placeholder="{{ __('Why (optional), e.g. with CBC report') }}">
                                        </div>
                                        <button type="button" @click="removeFollowUp(i)" class="mt-2 px-1 text-gray-400 hover:text-red-600" aria-label="{{ __('Remove') }}">✕</button>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ([3 => __(':n days', ['n' => \App\Support\Fmt::num(3, $loc)]), 7 => __(':n days', ['n' => \App\Support\Fmt::num(7, $loc)]), 14 => __(':n days', ['n' => \App\Support\Fmt::num(14, $loc)]), 30 => __('1 month'), 90 => __('3 months')] as $d => $label)
                                    <button type="button" @click="addFollowUp({{ $d }})" class="chip">{{ $label }}</button>
                                @endforeach
                                <button type="button" @click="addFollowUp()" class="px-1 text-xs link">+ {{ __('Another visit') }}</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center gap-3 border-t border-gray-200 bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-panel sm:border">
            <label x-show="warnings.length" x-cloak class="inline-flex items-center gap-2 text-sm font-medium text-red-700">
                <input type="checkbox" name="acknowledge_warnings" value="1" class="border-red-400"> {{ __('I have reviewed the warnings') }}
            </label>
            <span x-show="hasUnpicked()" x-cloak class="text-sm text-red-700">{{ __('Pick every medicine from the list before saving.') }}</span>
            <div class="flex-1"></div>

            <x-btn name="action" value="draft" variant="secondary">{{ __('Save draft') }}</x-btn>
            <x-btn name="action" value="final" :onclick="'return confirm(' . \Illuminate\Support\Js::from(__('Finalise this prescription? It cannot be edited afterwards.')) . ')'">{{ __('Finalise') }}</x-btn>
        </div>
    </form>
</x-app-layout>
