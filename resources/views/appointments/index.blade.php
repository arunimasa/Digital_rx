<x-app-layout :title="__('Appointments')">
    @php
        $loc = app()->getLocale();
        $user = auth()->user();
        $types = ['new' => __('New patient'), 'follow_up' => __('Follow-up'), 'report' => __('Report check')];
        $q = fn ($extra = []) => array_filter(['doctor' => $doctor?->id, 'date' => $date->toDateString()] + $extra);
        $taka = fn ($v) => '৳' . \App\Support\Fmt::num((float) $v, $loc);
        $time = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('g:i A') : '';
        $isToday = $date->isToday();
    @endphp

    <x-slot name="header">
        <x-page-header :title="__('Appointments')" :subtitle="$doctor ? $doctor->name : null">
            <x-slot name="actions">
                @if ($doctors->count() > 1)
                    <form method="GET" class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                        <label for="doctor" class="text-gray-600">{{ __('Doctor') }}</label>
                        <select id="doctor" name="doctor" onchange="this.form.submit()" class="py-1.5 text-sm">
                            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected($doctor?->id === $d->id)>{{ $d->name }}</option>@endforeach
                        </select>
                    </form>
                @endif
                <div class="flex items-center rounded-md border border-gray-300 bg-white text-sm">
                    <a href="{{ route('appointments.index', $q(['date' => $date->copy()->subDay()->toDateString()])) }}" class="px-2.5 py-1.5 hover:bg-gray-100" aria-label="{{ __('Previous day') }}">‹</a>
                    <form method="GET" class="border-x border-gray-300">
                        <input type="hidden" name="doctor" value="{{ $doctor?->id }}">
                        <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="border-0 py-1.5 text-sm focus:ring-0" aria-label="{{ __('Date') }}">
                    </form>
                    <a href="{{ route('appointments.index', $q(['date' => $date->copy()->addDay()->toDateString()])) }}" class="px-2.5 py-1.5 hover:bg-gray-100" aria-label="{{ __('Next day') }}">›</a>
                </div>
                @unless ($isToday)<x-btn :href="route('appointments.index', $q(['date' => today()->toDateString()]))" variant="secondary" size="sm">{{ __('Today') }}</x-btn>@endunless
            </x-slot>
        </x-page-header>
    </x-slot>

    @if (! $doctor)
        <x-panel>
            <p class="text-sm text-gray-700">{{ $user->isAssistant() ? __('You are not linked to a doctor yet. Ask the admin to choose your doctor in Users.') : __('No doctor accounts yet.') }}</p>
        </x-panel>
    @else
        <div class="space-y-5">
            {{-- The day at a glance --}}
            <section class="panel grid grid-cols-2 divide-gray-200 sm:grid-cols-5 sm:divide-x">
                @foreach ([
                    [__('Serials'), \App\Support\Fmt::num($summary['total'], $loc), null],
                    [__('Waiting'), \App\Support\Fmt::num($summary['waiting'], $loc), null],
                    [__('Seen'), \App\Support\Fmt::num($summary['done'], $loc), null],
                    [__('Fees collected'), $taka($summary['collected']), null],
                    [__('Fees due'), $taka($summary['due']), $summary['due'] > 0 ? 'text-red-700' : null],
                ] as [$label, $value, $tone])
                    <div class="px-5 py-3">
                        <div class="text-xs font-medium text-gray-600">{{ $label }}</div>
                        <div class="mt-0.5 text-2xl font-bold tabular-nums {{ $tone ?? 'text-gray-900' }}" style="font-stretch:110%">{{ $value }}</div>
                    </div>
                @endforeach
            </section>

            <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                {{-- Queue --}}
                <x-panel :flush="true">
                    <x-slot name="title">{{ $isToday ? __("Today's serials") : \App\Support\Fmt::date($date, $loc) }}</x-slot>
                    <x-slot name="actions">
                        <span class="text-xs text-gray-500">
                            @forelse ($sitting as $s)
                                {{ ($s->clinic?->full_name ?? __('No clinic set')) . ', ' . $time($s->start_time) . '–' . $time($s->end_time)
                                    . ($s->max_patients ? ' · ' . __('max :n', ['n' => \App\Support\Fmt::num($s->max_patients, $loc)]) : '')
                                    . ($loop->last ? '' : '; ') }}
                            @empty
                                {{ __('No sitting on this day in the schedule.') }} <a href="{{ route('schedules.index', ['doctor' => $doctor->id]) }}" class="link">{{ __('Schedule & fees') }}</a>
                            @endforelse
                        </span>
                    </x-slot>

                    @if ($appointments->isEmpty())
                        <p class="px-5 py-12 text-center text-sm text-gray-500">{{ __('No serials booked for this day.') }}</p>
                    @else
                        <ul class="divide-y divide-gray-100">
                            @foreach ($appointments as $a)
                                <li x-data="{ edit: false }" @class(['px-4 py-3', 'bg-brand-50 shadow-[inset_4px_0_0_theme(colors.brand.600)]' => $a->status === 'ready', 'opacity-60' => in_array($a->status, ['done', 'cancelled'], true)])>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-lg font-bold tabular-nums text-brand-800 ring-1 ring-brand-300" title="{{ __('Serial') }}">{{ \App\Support\Fmt::num($a->serial_no, $loc) }}</span>
                                        <div class="min-w-[12rem] flex-1">
                                            <a href="{{ route('patients.show', $a->patient_id) }}" class="font-semibold text-gray-900 hover:text-brand-700">{{ $a->patient?->name }}</a>
                                            <span class="ml-1 text-xs tabular-nums text-gray-500">{{ $a->patient?->patient_code }}</span>
                                            @if ($a->status === 'ready')<x-in-visit :appointment="$a" :doctor="false" class="ml-1" />@endif
                                            <div class="text-xs text-gray-600">
                                                {{ collect([$types[$a->visit_type], $a->patient?->mobile, $a->expected_time ? $time($a->expected_time) : null, $a->note])->filter()->implode(' · ') }}
                                            </div>
                                        </div>
                                        <button type="button" @click="edit = !edit" class="text-left text-sm" title="{{ __('Change fee or visit type') }}">
                                            <span class="font-semibold tabular-nums">{{ $taka($a->fee) }}</span>
                                            <span @class(['pill ml-1', 'pill-green' => $a->fee_paid, 'pill-red' => ! $a->fee_paid && $a->fee > 0, 'pill-gray' => ! $a->fee_paid && $a->fee == 0])>{{ $a->fee_paid ? __('Paid') : ($a->fee > 0 ? __('Unpaid') : __('Free')) }}</span>
                                        </button>
                                        @unless ($a->status === 'ready')<x-status-badge :status="$a->status" />@endunless {{-- in visit: the mark by the name says it --}}

                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @php($step = fn ($status, $label, $variant = 'secondary', $extra = '') => view('appointments._step', ['a' => $a, 'status' => $status, 'label' => $label, 'variant' => $variant, 'extra' => $extra]))
                                            @switch($a->status)
                                                @case('booked')
                                                    {!! $step('arrived', __('Arrived')) !!}
                                                    {!! $step('cancelled', __('Cancel'), 'ghost') !!}
                                                    @break
                                                @case('arrived')
                                                    {!! $step('ready', __('Send in'), 'primary') !!}
                                                    @break
                                                @case('ready')
                                                    @if ($user->id === $a->doctor_id)
                                                        <x-btn :href="route('prescriptions.create', ['appointment' => $a->id])" size="sm">{{ __('Write prescription') }}</x-btn>
                                                    @else
                                                        <span class="text-xs text-brand-800">{{ __('With the doctor since :t', ['t' => $a->ready_at?->format('g:i A')]) }}</span>
                                                    @endif
                                                    @break
                                                @case('seen')
                                                    @if ($a->prescription)
                                                        <x-btn :href="route('prescriptions.print', $a->prescription)" target="_blank" variant="secondary" size="sm">{{ __('Print') }}</x-btn>
                                                    @endif
                                                    {!! $step('done', __('Done'), 'primary', $a->fee_paid ? '' : 'fee') !!}
                                                    @break
                                                @case('done')
                                                    <span class="text-xs text-gray-500">{{ __('Done at :t', ['t' => $a->done_at?->format('g:i A')]) }}</span>
                                                    @break
                                                @case('cancelled')
                                                    {!! $step('booked', __('Book again'), 'ghost') !!}
                                                    @break
                                            @endswitch
                                            @if ($user->id === $a->doctor_id && $a->status === 'arrived')
                                                <x-btn :href="route('prescriptions.create', ['appointment' => $a->id])" size="sm" variant="ghost">{{ __('Write prescription') }}</x-btn>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Fee and visit type --}}
                                    <form x-show="edit" x-cloak method="POST" action="{{ route('appointments.update', $a) }}" class="mt-3 flex flex-wrap items-end gap-3 rounded-md bg-gray-50 p-3 ring-1 ring-gray-200">
                                        @csrf @method('PUT')
                                        <div>
                                            <label class="field-label" for="vt-{{ $a->id }}">{{ __('Visit type') }}</label>
                                            <select id="vt-{{ $a->id }}" name="visit_type" class="py-1.5 text-sm">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected($a->visit_type === $k)>{{ $l }}</option>@endforeach</select>
                                        </div>
                                        <div>
                                            <label class="field-label" for="fee-{{ $a->id }}">{{ __('Fee') }} (৳)</label>
                                            <input id="fee-{{ $a->id }}" type="number" step="1" min="0" name="fee" value="{{ $a->fee + 0 }}" class="w-28 py-1.5 text-sm">
                                        </div>
                                        <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="fee_paid" value="1" @checked($a->fee_paid)> {{ __('Paid') }}</label>
                                        <div class="min-w-[12rem] flex-1">
                                            <label class="field-label" for="note-{{ $a->id }}">{{ __('Note') }}</label>
                                            <input id="note-{{ $a->id }}" name="note" value="{{ $a->note }}" maxlength="255" class="w-full py-1.5 text-sm">
                                        </div>
                                        <x-btn size="sm">{{ __('Save') }}</x-btn>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                {{-- Book a serial --}}
                <x-panel :title="__('Book a serial')" class="self-start">
                    <form method="POST" action="{{ route('appointments.store') }}" class="space-y-3"
                          x-data="bookForm(@js(['fees' => $feeTable, 'date' => $date->toDateString(), 'search' => route('patients.search'), 'clinic' => (string) ($sitting->first()?->clinic_id ?? '')]))">
                        @csrf
                        <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
                        <input type="hidden" name="patient_id" :value="patient?.id ?? ''">

                        <div class="relative">
                            <label class="field-label" for="book-patient">{{ __('Patient') }}</label>
                            <template x-if="patient">
                                <div class="flex items-center justify-between rounded-md bg-brand-50 px-3 py-2 text-sm ring-1 ring-brand-200">
                                    <span><span class="font-semibold" x-text="patient.name"></span> <span class="tabular-nums text-gray-500" x-text="patient.code"></span></span>
                                    <button type="button" class="text-xs link" @click="patient = null">{{ __('Change') }}</button>
                                </div>
                            </template>
                            <div x-show="!patient">
                                <input id="book-patient" type="search" x-model="q" @input.debounce.200ms="find()" @focus="open = true" @blur="setTimeout(() => open = false, 150)"
                                       autocomplete="off" class="w-full" placeholder="{{ __('ID, name or mobile') }}">
                                <ul x-show="open && results.length" x-cloak class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-md border border-gray-200 bg-white text-sm shadow-lg">
                                    <template x-for="r in results" :key="r.id">
                                        <li @mousedown.prevent="patient = r; q = ''; results = []" class="cursor-pointer px-3 py-2 hover:bg-brand-50">
                                            <span class="font-medium" x-text="r.name"></span> <span class="tabular-nums text-gray-500" x-text="r.code"></span>
                                            <span class="block text-xs text-gray-500" x-text="[r.age, r.sex, r.mobile].filter(Boolean).join(', ')"></span>
                                        </li>
                                    </template>
                                </ul>
                                <a href="{{ route('patients.create') }}" class="mt-1 inline-block text-xs link">+ {{ __('Register a new patient') }}</a>
                            </div>
                            <x-input-error :messages="$errors->get('patient_id')" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="field-label" for="book-date">{{ __('Date') }}</label>
                                <input id="book-date" type="date" name="appointment_date" x-model="date" @change="fill()" min="{{ today()->toDateString() }}" class="w-full text-sm">
                            </div>
                            <div>
                                <label class="field-label" for="book-type">{{ __('Visit type') }}</label>
                                <select id="book-type" name="visit_type" x-model="type" @change="fill()" class="w-full text-sm">
                                    @foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <x-input-error :messages="$errors->get('appointment_date')" />

                        <div>
                            <label class="field-label" for="book-clinic">{{ __('Clinic / chamber') }}</label>
                            <select id="book-clinic" name="clinic_id" x-model="clinic" @change="fill()" class="w-full text-sm">
                                <option value="">—</option>
                                @foreach ($clinics as $c)<option value="{{ $c->id }}">{{ $c->full_name }}</option>@endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-end gap-3">
                            <div>
                                <label class="field-label" for="book-fee">{{ __('Fee') }} (৳)</label>
                                <input id="book-fee" type="number" min="0" step="1" name="fee" x-model="fee" class="w-full text-sm">
                            </div>
                            <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="fee_paid" value="1"> {{ __('Paid now') }}</label>
                        </div>
                        <p class="field-hint !mt-0" x-show="fromSchedule" x-cloak>{{ __('Fee from the schedule. You can change it.') }}</p>

                        <div>
                            <label class="field-label" for="book-note">{{ __('Note') }}</label>
                            <input id="book-note" name="note" maxlength="255" class="w-full text-sm" placeholder="{{ __('e.g. bring old reports') }}">
                        </div>
                        <label class="flex items-center gap-2 text-sm" x-show="date === '{{ today()->toDateString() }}'"><input type="checkbox" name="arrived" value="1" checked> {{ __('Patient is here now') }}</label>

                        <x-btn class="w-full">{{ __('Book serial') }}</x-btn>
                    </form>
                </x-panel>
            </div>
        </div>
    @endif

</x-app-layout>
