@php($loc = app()->getLocale())
<x-app-layout :title="$rx->rx_number">
    <x-slot name="header">
        <x-page-header :title="__('Prescription') . ' ' . $rx->rx_number" :subtitle="\App\Support\Fmt::date($rx->visit_date, $loc) . ' · ' . $rx->doctor?->name">
            <x-slot name="actions">
                <x-status-badge :status="$rx->status" />
                @can('update', $rx)
                    <x-btn :href="route('prescriptions.edit', $rx)" variant="secondary">{{ __('Edit draft') }}</x-btn>
                @endcan
                <x-btn :href="route('prescriptions.print', [$rx, 'size' => 'A4'])" target="_blank" variant="secondary">{{ __('Print A4') }}</x-btn>
                <x-btn :href="route('prescriptions.print', [$rx, 'size' => 'A5'])" target="_blank" variant="secondary">{{ __('Print A5') }}</x-btn>
                <x-btn :href="route('prescriptions.pdf', $rx)" variant="secondary">{{ __('Download PDF') }}</x-btn>
                @if (auth()->user()->isDoctor())
                    <x-btn :href="route('prescriptions.create', ['repeat' => $rx->id])">{{ __('Repeat Rx') }}</x-btn>
                @endif
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="max-w-6xl space-y-5">
        @if ($rx->isDraft())
            <div class="rounded-panel border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ __('This is a draft. Finalise it to give it to the patient; drafts print with a DRAFT mark.') }}</div>
        @endif
        @if ($warnings)
            <div class="rounded-panel border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <div class="font-semibold">{{ __('Safety warnings') }}</div>
                <ul class="list-disc ms-5">@foreach ($warnings as $w)<li>{{ $w['message'] }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="panel flex flex-wrap items-baseline gap-x-6 gap-y-2 px-5 py-4 text-sm">
            <div>
                <a href="{{ route('patients.show', $rx->patient_id) }}" class="text-lg font-semibold text-gray-900 hover:text-brand-700" style="font-stretch:108%">{{ $rx->patient->name }}</a>
                <span class="ml-1 tabular-nums text-gray-500">{{ $rx->patient->patient_code }}</span>
            </div>
            <div class="text-gray-700">{{ collect([$rx->patient->ageLabel($loc), $rx->patient->sexLabel($loc), $rx->patient->mobile])->filter()->implode(', ') }}</div>
            @if ($rx->patient->allergy_list)<div class="rounded-md bg-red-50 px-2 py-0.5 text-red-800 ring-1 ring-red-200"><span class="font-semibold">{{ __('Allergies') }}:</span> {{ $rx->patient->allergy_list }}</div>@endif
            @if ($rx->copiedFrom)
                <div class="text-xs text-gray-500">{{ __('Repeated from') }} <a class="link" href="{{ route('prescriptions.show', $rx->copiedFrom) }}">{{ $rx->copiedFrom->rx_number }}</a></div>
            @endif
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
            <section class="panel divide-y divide-gray-100 text-sm">
                @if ($rx->clinic || $rx->hospital)
                    <div class="p-4 text-gray-700">
                        <div class="pad-label mb-0.5">{{ __('Clinic / chamber') }}</div>
                        {{ collect([$rx->hospital?->name, $rx->clinic?->name])->filter()->implode(', ') }}
                    </div>
                @endif
                @if ($rx->complaints)
                    <div class="space-y-1 p-4">
                        <div class="pad-label">{{ __('Chief complaints') }}</div>
                        <div class="whitespace-pre-line">{{ $rx->complaints }}</div>
                    </div>
                @endif
                @if ($rx->vitals->isNotEmpty())
                    <div class="p-4">
                        <div class="pad-label mb-1">{{ __('On examination') }}</div>
                        <dl class="grid grid-cols-2 gap-x-3 gap-y-1 tabular-nums">
                            @foreach ($rx->vitals->sortBy(fn ($v) => $v->vital?->sort_order) as $v)
                                <dt class="text-gray-500">{{ $v->vital?->name() }}</dt><dd>{{ $v->value }} {{ $v->vital?->unit }}</dd>
                            @endforeach
                            @if ($rx->bmi())<dt class="text-gray-500">BMI</dt><dd>{{ $rx->bmi() }}</dd>@endif
                        </dl>
                    </div>
                @endif
                @if ($rx->diagnoses->isNotEmpty() || $rx->diagnosis)
                    <div class="space-y-1.5 p-4">
                        <div class="pad-label">{{ __('Diagnosis') }}</div>
                        @foreach ($rx->diagnoses as $d)
                            <div class="flex items-baseline gap-2">
                                <span @class(['font-semibold' => $loop->first])>{{ $d->name() }}</span>
                                @if ($d->icd10)<span class="text-xs text-gray-500">{{ $d->icd10 }}</span>@endif
                                @if ($loop->first && $rx->diagnoses->count() > 1)<span class="pill pill-green">{{ __('Main') }}</span>@endif
                            </div>
                        @endforeach
                        @if ($rx->diagnosis)<div class="whitespace-pre-line text-gray-700">{{ $rx->diagnosis }}</div>@endif
                    </div>
                @endif
                @if ($rx->tests->isNotEmpty())
                    <div class="p-4">
                        <div class="pad-label mb-1">{{ __('Investigations / tests') }}</div>
                        <ul class="list-disc ms-5">@foreach ($rx->tests as $t)<li>{{ $t->name }}</li>@endforeach</ul>
                    </div>
                @endif
            </section>

            <section class="rx-pad text-sm">
                <span class="rx-mark absolute left-2.5 top-3" aria-hidden="true">℞</span>
                <div class="space-y-5 py-4 pl-[4.5rem] pr-5">
                    <ol class="space-y-3">
                        @forelse ($rx->medicines as $m)
                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right tabular-nums text-gray-400">{{ \App\Support\Fmt::num($loop->iteration, $loc) }}.</span>
                                <div><div class="font-semibold text-gray-900">{{ $m->label }} <span class="text-xs font-normal text-gray-500">{{ $m->generic_name }}</span></div>
                                    <div class="text-gray-700">{{ collect([$m->dose, $m->timing, $m->instruction, $m->duration])->filter()->implode(' — ') }}</div>
                                    @if ($m->remarks)<div class="text-xs italic text-gray-600">{{ $m->remarks }}</div>@endif</div>
                            </li>
                        @empty
                            <li class="text-gray-500">{{ __('No medicines.') }}</li>
                        @endforelse
                    </ol>
                    @if ($rx->advices->isNotEmpty())
                        <div class="border-t border-gray-200 pt-4"><div class="pad-label mb-1">{{ __('Advice') }}</div>
                            <ul class="list-disc ms-5">@foreach ($rx->advices as $a)<li>{{ $a->text }}</li>@endforeach</ul></div>
                    @endif
                    @if ($rx->followUps->isNotEmpty())
                        <div><div class="pad-label mb-1">{{ __('Next visits') }}</div>
                            <ul class="space-y-0.5">@foreach ($rx->followUps as $f)<li>{{ \App\Support\Fmt::date($f->visit_date, $loc) }}@if ($f->note) <span class="text-gray-600">— {{ $f->note }}</span>@endif</li>@endforeach</ul></div>
                    @endif
                </div>
            </section>
        </div>

        @can('delete', $rx)
            <form method="POST" action="{{ route('prescriptions.destroy', $rx) }}" class="text-right" onsubmit="return confirm(this.dataset.msg)" data-msg="{{ __('Delete this draft?') }}">
                @csrf @method('DELETE')
                <x-btn variant="ghost" class="!text-red-700">{{ __('Delete draft') }}</x-btn>
            </form>
        @endcan
    </div>
</x-app-layout>
