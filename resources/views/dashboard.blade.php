@php
    use App\Support\Fmt;
    $user = auth()->user();
    $loc = app()->getLocale();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));
    $dateLine = $loc === 'bn'
        ? Fmt::bnDigits(now()->format('j')) . ' ' . [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][(int) now()->format('n')] . ' ' . Fmt::bnDigits(now()->format('Y'))
        : now()->format('l, j F Y');
@endphp
<x-app-layout :title="__('Dashboard')">
    <x-slot name="header">
        <x-page-header :title="$greeting . ', ' . $user->name" :subtitle="$dateLine">
            <x-slot name="actions">
                <x-btn :href="route('patients.create')" variant="secondary">{{ __('New patient') }}</x-btn>
                @if ($user->isDoctor())
                    <x-btn :href="route('prescriptions.create')">{{ __('New prescription') }}</x-btn>
                @endif
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($user->isDoctor() && ! $user->doctorProfile)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span>{{ __('Your doctor profile is incomplete. It is printed on every prescription.') }}</span>
            <x-btn :href="route('doctor-profile.edit')" size="sm" variant="secondary">{{ __('Complete it now') }}</x-btn>
        </div>
    @endif

    {{-- Who is waiting today --}}
    @if ($queue->isNotEmpty())
        <section class="mb-5 overflow-hidden rounded-panel border border-brand-300 bg-brand-50" aria-label="{{ __('Waiting now') }}">
            <div class="flex items-center justify-between gap-3 border-b border-brand-200 px-4 py-2.5">
                <h2 class="section-title text-brand-900">{{ __('Waiting now') }}</h2>
                <a href="{{ route('appointments.index') }}" class="text-sm link">{{ __('All appointments') }}</a>
            </div>
            <ul class="divide-y divide-brand-200/70">
                @foreach ($queue as $a)
                    <li @class(['flex flex-wrap items-center gap-3 px-4 py-2.5 text-sm', 'bg-white shadow-[inset_4px_0_0_theme(colors.brand.600)]' => $a->status === 'ready'])>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white font-bold tabular-nums text-brand-800 ring-1 ring-brand-300">{{ Fmt::num($a->serial_no, $loc) }}</span>
                        <span class="min-w-0 flex-1"><span class="font-semibold text-gray-900">{{ $a->patient?->name }}</span>
                            @if ($a->status === 'ready')<x-in-visit :appointment="$a" :doctor="! $user->isDoctor()" class="mx-1" />@endif
                            <span class="text-gray-600">· {{ ['new' => __('New patient'), 'follow_up' => __('Follow-up'), 'report' => __('Report check')][$a->visit_type] }}</span>
                            @unless ($user->isDoctor())<span class="text-gray-500">· {{ $a->doctor?->name }}</span>@endunless</span>
                        @unless ($a->status === 'ready')<x-status-badge :status="$a->status" />@endunless {{-- in visit: the mark by the name says it --}}
                        @if ($user->isDoctor() && in_array($a->status, ['arrived', 'ready'], true))
                            <x-btn :href="route('prescriptions.create', ['appointment' => $a->id])" size="sm">{{ __('Write prescription') }}</x-btn>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Today band --}}
    <section class="panel grid grid-cols-2 divide-gray-200 sm:grid-cols-3 lg:grid-cols-5 lg:divide-x" aria-label="{{ __('Today') }}">
        @foreach ([
            [__("Today's patients"), $stats['patients_today'], null],
            [__('Final Rx today'), $stats['rx_today'], null],
            [__('Drafts pending'), $stats['drafts'], route('prescriptions.index', ['status' => 'draft'])],
            [__('New registrations today'), $stats['new_patients'], null],
            [__('Total patients'), $stats['total_patients'], route('patients.index')],
        ] as [$label, $value, $href])
            <div class="px-5 py-4">
                <div class="text-sm text-gray-600">{{ $label }}</div>
                <div class="mt-1 text-3xl font-bold tabular-nums text-gray-900" style="font-stretch:110%">
                    @if ($href)<a href="{{ $href }}" class="hover:text-brand-700">{{ Fmt::num($value, $loc) }}</a>@else{{ Fmt::num($value, $loc) }}@endif
                </div>
            </div>
        @endforeach
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Today\'s patients')" flush class="lg:col-span-2">
            <x-slot name="actions"><a href="{{ route('prescriptions.index', ['from' => now()->toDateString()]) }}" class="link">{{ __('See all') }}</a></x-slot>
            @if ($todayList->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-gray-500">{{ __('No prescriptions yet today.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th>{{ __('Patient') }}</th><th>{{ __('Rx no') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($todayList as $rx)
                            <tr>
                                <td><a class="font-medium text-gray-900 hover:text-brand-700" href="{{ route('patients.show', $rx->patient_id) }}">{{ $rx->patient?->name }}</a>
                                    <div class="text-xs text-gray-500">{{ $rx->patient?->patient_code }}</div></td>
                                <td class="text-gray-600">{{ $rx->rx_number }}</td>
                                <td><x-status-badge :status="$rx->status" /></td>
                                <td class="text-right"><a class="link" href="{{ route('prescriptions.show', $rx) }}">{{ __('Open') }}</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>

        <x-panel :title="__('Follow-ups due (next :days days)', ['days' => Fmt::num($days, $loc)])" flush>
            @forelse ($followUps as $f)
                <a href="{{ route('patients.show', $f->prescription->patient_id) }}" class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 last:border-0 hover:bg-brand-50/50">
                    <span @class(['w-14 shrink-0 rounded-md py-1 text-center text-xs font-semibold', 'bg-brand-600 text-white' => $f->visit_date->isToday(), 'bg-gray-100 text-gray-700' => ! $f->visit_date->isToday()])>
                        {{ $f->visit_date->isToday() ? __('Today') : Fmt::num($f->visit_date->format('d/m'), $loc) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium text-gray-900">{{ $f->prescription->patient?->name }}</span>
                        <span class="block truncate text-xs text-gray-500">{{ collect([$f->prescription->patient?->mobile, $f->note])->filter()->implode(' · ') }}</span>
                    </span>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-gray-500">{{ __('No follow-ups due.') }}</p>
            @endforelse
        </x-panel>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Top medicines (last 30 days)')" class="lg:col-span-2">
            @php($max = max(1, (int) $topMedicines->max('total')))
            @forelse ($topMedicines as $m)
                <div class="grid grid-cols-[minmax(0,12rem)_1fr_auto] items-center gap-3 py-1.5 text-sm">
                    <span class="truncate text-gray-800">{{ $m->brand_name }} <span class="text-gray-500">{{ $m->strength }}</span></span>
                    <span class="h-2 rounded-full bg-gray-100"><span class="block h-2 rounded-full bg-brand-500" style="width: {{ round($m->total / $max * 100) }}%"></span></span>
                    <span class="w-8 text-right tabular-nums text-gray-600">{{ Fmt::num($m->total, $loc) }}</span>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-gray-500">{{ __('No data yet.') }}</p>
            @endforelse
        </x-panel>

        <x-panel :title="__('Missed follow-ups (last 7 days)')" flush>
            @forelse ($missed as $f)
                <a href="{{ route('patients.show', $f->prescription->patient_id) }}" class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 last:border-0 hover:bg-red-50/50">
                    <span class="w-14 shrink-0 rounded-md bg-red-50 py-1 text-center text-xs font-semibold text-red-700">{{ Fmt::num($f->visit_date->format('d/m'), $loc) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium text-gray-900">{{ $f->prescription->patient?->name }}</span>
                        <span class="block text-xs text-gray-500">{{ $f->prescription->patient?->mobile }}</span>
                    </span>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-gray-500">{{ __('None.') }}</p>
            @endforelse
        </x-panel>
    </div>
</x-app-layout>
