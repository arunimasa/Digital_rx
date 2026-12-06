<x-app-layout :title="__('Templates')">
    @php
        $loc = app()->getLocale();
        $n = fn ($v) => \App\Support\Fmt::num($v, $loc);
        $shown = $q === '' ? $rows : $rows->filter(fn ($r) => str_contains(mb_strtolower($r->diagnosis->name_en . ' ' . $r->diagnosis->name_bn . ' ' . $r->diagnosis->icd10), mb_strtolower($q)));
        $link = fn ($d) => route('templates.show', [$d] + (request('doctor') ? ['doctor' => request('doctor')] : []));
    @endphp
    <x-slot name="header">
        <x-page-header :title="__('Templates')"
            :subtitle="__('One template per diagnosis, worked out from the finalised prescriptions where it was the main diagnosis. Open one to see how the medication changed.')">
            <x-slot name="actions">@include('diagnosis-templates._doctor-picker')</x-slot>
        </x-page-header>
    </x-slot>

    @if (! $doctor)
        <x-panel><p class="text-sm text-gray-600">{{ __('No doctor accounts yet.') }}</p></x-panel>
    @elseif ($rows->isEmpty())
        <x-panel>
            <div class="py-8 text-center">
                <p class="font-semibold text-gray-800">{{ __('No templates yet.') }}</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-gray-600">{{ __('Pick a main diagnosis when you write a prescription. Each diagnosis you finalise prescriptions for appears here.') }}</p>
            </div>
        </x-panel>
    @else
        <div class="space-y-4">
            <form method="GET" class="flex max-w-md gap-2">
                @if (request('doctor'))<input type="hidden" name="doctor" value="{{ request('doctor') }}">@endif
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search diagnosis or ICD-10') }}" class="w-full text-sm">
                <x-btn variant="secondary">{{ __('Search') }}</x-btn>
            </form>

            <x-panel :flush="true">
                <ul class="divide-y divide-gray-100">
                    @forelse ($shown as $r)
                        <li>
                            <a href="{{ $link($r->diagnosis) }}" class="grid items-center gap-x-6 gap-y-2 px-5 py-4 hover:bg-brand-50/50 md:grid-cols-[minmax(0,16rem)_minmax(0,1fr)_auto]">
                                <div>
                                    <div class="font-semibold text-gray-900">{{ $r->diagnosis->name() }}</div>
                                    <div class="text-xs text-gray-500">{{ collect([$loc === 'bn' ? $r->diagnosis->name_en : $r->diagnosis->name_bn, $r->diagnosis->icd10])->filter()->implode(' · ') }}</div>
                                </div>
                                <div class="flex min-w-0 flex-wrap gap-1.5">
                                    @foreach ($r->medicines as $m)
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-700">{{ $m }}</span>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-4 text-sm md:justify-end">
                                    <span class="text-right">
                                        <span class="block font-semibold tabular-nums">{{ $n($r->total) }} {{ __('prescriptions') }}</span>
                                        <span class="block text-xs text-gray-500">{{ __('last :d', ['d' => \App\Support\Fmt::date($r->last_seen, $loc)]) }}</span>
                                    </span>
                                    @if ($r->ready)
                                        <span class="pill pill-green">{{ __('Suggested') }}</span>
                                    @else
                                        <span class="pill pill-gray" title="{{ __('Suggested on the prescription screen after enough recent cases') }}">{{ __(':n more needed', ['n' => $n($r->needed)]) }}</span>
                                    @endif
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-gray-500">{{ __('Nothing found.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>
    @endif
</x-app-layout>
