<x-app-layout :title="$diagnosis->name() . ' · ' . __('Templates')">
    @php
        $loc = app()->getLocale();
        $n = fn ($v) => \App\Support\Fmt::num($v, $loc);
        $month = fn ($m) => $loc === 'bn'
            ? [1 => 'জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'][(int) $m->format('n')] . ' ' . $n($m->format('Y'))
            : $m->format('M Y');
        $other = $loc === 'bn' ? $diagnosis->name_en : $diagnosis->name_bn;
        $back = route('templates.index', request('doctor') ? ['doctor' => request('doctor')] : []);
        $gridMonths = $grid['months']->slice(-12)->values();
    @endphp
    <x-slot name="header">
        <x-page-header :title="$diagnosis->name()" :subtitle="trim(collect([$other !== $diagnosis->name() ? $other : null, $diagnosis->icd10 ? 'ICD-10 ' . $diagnosis->icd10 : null, $doctor->name])->filter()->implode(' · '))">
            <x-slot name="actions">
                @include('diagnosis-templates._doctor-picker')
                <x-btn :href="$back" variant="secondary">{{ __('All templates') }}</x-btn>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($cases === 0)
        <x-panel><p class="text-sm text-gray-600">{{ __('No finalised prescriptions with this main diagnosis yet.') }}</p></x-panel>
    @else
    <div class="space-y-5">
        {{-- Summary --}}
        <section class="panel grid grid-cols-2 divide-gray-200 lg:grid-cols-4 lg:divide-x">
            @foreach ([
                [__('Prescriptions'), $n($cases), null],
                [__('First'), \App\Support\Fmt::date($first_seen, $loc), null],
                [__('Latest'), \App\Support\Fmt::date($last_seen, $loc), null],
                [__('Changes in medication'), $n(collect($periods)->sum(fn ($p) => empty($p['changes']['first']) ? count($p['changes']['added']) + count($p['changes']['stopped']) + count($p['changes']['dose']) + count($p['changes']['switched']) : 0)), null],
            ] as [$label, $value])
                <div class="px-5 py-4">
                    <div class="text-xs font-medium text-gray-600">{{ $label }}</div>
                    <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900" style="font-stretch:110%">{{ $value }}</div>
                </div>
            @endforeach
        </section>

        {{-- The template now --}}
        <x-panel :title="__('Usual treatment now')">
            <x-slot name="actions"><span class="text-xs text-gray-500">{{ __('Last :m months; offered on the prescription screen when this diagnosis is picked', ['m' => $n($settings['window_months'])]) }}</span></x-slot>
            @if (! $current)
                <p class="text-sm text-gray-600">{{ __('Needs at least :n prescriptions with this main diagnosis in the last :m months before it is suggested.', ['n' => $n($settings['min_cases']), 'm' => $n($settings['window_months'])]) }}</p>
            @else
                <div class="grid gap-6 lg:grid-cols-5">
                    <div class="lg:col-span-3">
                        <h3 class="mb-2 text-xs font-semibold text-gray-600">{{ __('Medicines') }}</h3>
                        @forelse ($current['medicines'] as $m)
                            <div class="flex items-baseline gap-3 border-b border-gray-100 py-2 text-sm last:border-0">
                                <span class="w-5 shrink-0 text-right text-xs tabular-nums text-gray-400">{{ $n($loop->iteration) }}.</span>
                                <div class="min-w-0 flex-1">
                                    <div class="font-medium">{{ $m['label'] }} <span class="text-xs font-normal text-gray-500">{{ $m['generic_name'] }}</span></div>
                                    <div class="text-gray-700">{{ collect([$m['dose'], $m['timing'], $m['instruction'], $m['duration']])->filter()->implode(' — ') }}</div>
                                    @if ($m['remarks'])
                                        <div class="text-xs italic text-gray-600">{{ $m['remarks'] }}</div>
                                    @endif
                                </div>
                                <span class="shrink-0 text-xs tabular-nums text-gray-600" title="{{ __('Share of prescriptions') }}">{{ $n($m['usage']) }}%</span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('No medicine is used often enough to include.') }}</p>
                        @endforelse
                    </div>
                    <div class="space-y-5 lg:col-span-2">
                        <div>
                            <h3 class="mb-2 text-xs font-semibold text-gray-600">{{ __('Tests') }}</h3>
                            <ul class="space-y-0.5 text-sm">
                                @forelse ($current['tests'] as $t)
                                    <li class="flex justify-between gap-3"><span>{{ $t['name'] }}</span><span class="text-xs tabular-nums text-gray-500">{{ $n($t['usage']) }}%</span></li>
                                @empty
                                    <li class="text-gray-500">—</li>
                                @endforelse
                            </ul>
                        </div>
                        <div>
                            <h3 class="mb-2 text-xs font-semibold text-gray-600">{{ __('Advice') }}</h3>
                            <ul class="space-y-0.5 text-sm">
                                @forelse ($current['advices'] as $a)
                                    <li class="flex justify-between gap-3"><span>{{ $a['text'] }}</span><span class="text-xs tabular-nums text-gray-500">{{ $n($a['usage']) }}%</span></li>
                                @empty
                                    <li class="text-gray-500">—</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            @endif
        </x-panel>

        {{-- Medicine share by month --}}
        @if ($grid['medicines']->isNotEmpty())
            <x-panel :title="__('Medicine use by month')" :flush="true">
                <x-slot name="actions"><span class="text-xs text-gray-500">{{ __('Share of that month\'s prescriptions. Darker = more.') }}</span></x-slot>
                <div class="overflow-x-auto p-4">
                    <table class="w-full border-separate text-xs" style="border-spacing: 2px">
                        <thead>
                            <tr>
                                <th class="min-w-[11rem] pr-2 text-left font-semibold text-gray-600">{{ __('Medicine') }}</th>
                                @foreach ($gridMonths as $m)<th class="min-w-[3.25rem] font-medium text-gray-500">{{ $month($m) }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($grid['medicines'] as $key => $med)
                                <tr>
                                    <td class="pr-2 text-sm text-gray-800">
                                        {{ $med['label'] }}
                                        @if ($med['generic'])<span class="block text-[0.7rem] text-gray-500">{{ $med['generic'] }}</span>@endif
                                    </td>
                                    @foreach ($gridMonths as $m)
                                        @php $v = $grid['share'][$m->format('Y-m')][$key] ?? null; @endphp
                                        <td class="h-9 rounded text-center tabular-nums {{ $v === null ? 'text-gray-300' : ($v >= 55 ? 'text-white' : 'text-gray-800') }}"
                                            style="background: {{ $v === null ? 'transparent' : 'color-mix(in srgb, #0E5A47 ' . max(8, $v) . '%, #EEF6F2)' }}"
                                            title="{{ $med['label'] }}, {{ $month($m) }}: {{ $v === null ? '—' : $n($v) . '%' }}">{{ $v === null ? '·' : $n($v) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        @endif

        {{-- History of changes --}}
        <x-panel :title="__('History of medication changes')">
            <ol class="relative ms-2 border-s-2 border-gray-200">
                @foreach ($periods as $p)
                    @php
                        $c = $p['changes'];
                        $changed = ! empty($c['first']) || $c['added'] || $c['stopped'] || $c['dose'] || $c['switched'];
                    @endphp
                    <li class="relative mb-6 ps-6 last:mb-0" x-data="{ open: false }">
                        <span @class(['absolute -start-[0.45rem] top-1.5 h-3 w-3 rounded-full ring-4 ring-white', 'bg-brand-600' => $changed, 'bg-gray-300' => ! $changed])></span>
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="font-semibold text-gray-900">{{ $month($p['month']) }}</span>
                            <span class="text-xs text-gray-500">{{ $n($p['cases']) }} {{ __('prescriptions') }}</span>
                            <button type="button" class="text-xs link" @click="open = !open" x-text="open ? '{{ __('Hide prescriptions') }}' : '{{ __('Show prescriptions') }}'"></button>
                        </div>

                        <div class="mt-2 space-y-1.5 text-sm">
                            @if (! empty($c['first']))
                                <p class="text-gray-600">{{ __('First time this diagnosis was treated.') }}</p>
                            @elseif (! $changed)
                                <p class="text-gray-500">{{ __('No change in medication.') }}</p>
                            @else
                                @foreach ($c['added'] as $m)
                                    <div class="flex gap-2"><span class="w-5 shrink-0 text-center font-bold text-brand-700" aria-label="{{ __('Started') }}">+</span>
                                        <span><span class="text-gray-500">{{ __('Started') }}:</span> <span class="font-medium">{{ $m['label'] }}</span> <span class="text-gray-600">{{ $m['detail'] }}</span></span></div>
                                @endforeach
                                @foreach ($c['stopped'] as $m)
                                    <div class="flex gap-2"><span class="w-5 shrink-0 text-center font-bold text-red-700" aria-label="{{ __('Stopped') }}">−</span>
                                        <span><span class="text-gray-500">{{ __('Stopped') }}:</span> <span class="line-through decoration-red-400">{{ $m['label'] }}</span></span></div>
                                @endforeach
                                @foreach ($c['switched'] as $m)
                                    <div class="flex gap-2"><span class="w-5 shrink-0 text-center font-bold text-amber-700" aria-label="{{ __('Switched') }}">⇄</span>
                                        <span><span class="text-gray-500">{{ __('Switched brand') }}:</span> {{ $m['from'] }} → <span class="font-medium">{{ $m['to'] }}</span> <span class="text-xs text-gray-500">({{ $m['generic'] }})</span></span></div>
                                @endforeach
                                @foreach ($c['dose'] as $m)
                                    <div class="flex gap-2"><span class="w-5 shrink-0 text-center font-bold text-amber-700" aria-label="{{ __('Dose changed') }}">~</span>
                                        <span><span class="text-gray-500">{{ __('Dose changed') }}:</span> <span class="font-medium">{{ $m['label'] }}</span> <span class="text-gray-500">{{ $m['from'] }}</span> → {{ $m['to'] }}</span></div>
                                @endforeach
                            @endif
                        </div>

                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($p['regimen'] as $m)
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs text-brand-900 ring-1 ring-brand-200" title="{{ $m['detail'] }}">{{ $m['label'] }} · {{ $n($m['share']) }}%</span>
                            @endforeach
                        </div>

                        <ul x-show="open" x-cloak class="mt-2 space-y-1 rounded-md bg-gray-50 p-3 text-sm ring-1 ring-gray-200">
                            @foreach ($p['prescriptions'] as $rx)
                                <li class="flex flex-wrap gap-x-3">
                                    <a href="{{ route('prescriptions.show', $rx) }}" class="link tabular-nums">{{ $rx->rx_number }}</a>
                                    <span class="text-gray-600">{{ \App\Support\Fmt::date($rx->visit_date, $loc) }}</span>
                                    <span>{{ $rx->patient?->name }}</span>
                                    <span class="text-gray-500">{{ $rx->medicines->pluck('brand_name')->implode(', ') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </x-panel>
    </div>
    @endif
</x-app-layout>
