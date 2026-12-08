<x-app-layout :title="__('Settings')">
    <x-slot name="header"><x-page-header :title="__('Settings')" :subtitle="__('Clinic-wide choices. Each doctor sets their own pad details in Doctor profile.')" /></x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-5xl space-y-5">
        @csrf @method('PUT')

        <x-panel :title="__('Clinic and numbering')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="field-label" for="clinic_name">{{ __('Clinic name') }}</label>
                    <input id="clinic_name" name="clinic_name" value="{{ old('clinic_name', $settings['clinic_name']) }}" class="w-full">
                    <x-input-error :messages="$errors->get('clinic_name')" />
                </div>
                <div>
                    <label class="field-label" for="patient_code_prefix">{{ __('Patient ID prefix') }}</label>
                    <input id="patient_code_prefix" name="patient_code_prefix" value="{{ old('patient_code_prefix', $settings['patient_code_prefix']) }}" class="w-full">
                    <p class="field-hint">{{ __('Example') }}: P-000123</p>
                    <x-input-error :messages="$errors->get('patient_code_prefix')" />
                </div>
                <div>
                    <label class="field-label" for="rx_number_prefix">{{ __('Rx number prefix') }}</label>
                    <input id="rx_number_prefix" name="rx_number_prefix" value="{{ old('rx_number_prefix', $settings['rx_number_prefix']) }}" class="w-full">
                    <p class="field-hint">{{ __('Example') }}: RX-{{ now()->year }}-000123</p>
                    <x-input-error :messages="$errors->get('rx_number_prefix')" />
                </div>
            </div>
        </x-panel>

        <x-panel :title="__('Printing and language')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="default_paper_size">{{ __('Default paper size') }}</label>
                    <select id="default_paper_size" name="default_paper_size" class="w-full">@foreach (['A4', 'A5'] as $s)<option @selected($settings['default_paper_size'] === $s)>{{ $s }}</option>@endforeach</select>
                </div>
                <div>
                    <label class="field-label" for="default_language">{{ __('Default prescription language') }}</label>
                    <select id="default_language" name="default_language" class="w-full"><option value="bn" @selected($settings['default_language'] === 'bn')>বাংলা</option><option value="en" @selected($settings['default_language'] === 'en')>English</option></select>
                </div>
                <div>
                    <label class="field-label" for="follow_up_alert_days">{{ __('Follow-up alert (days ahead)') }}</label>
                    <input id="follow_up_alert_days" type="number" name="follow_up_alert_days" value="{{ old('follow_up_alert_days', $settings['follow_up_alert_days']) }}" class="w-full">
                </div>
                <div>
                    <label class="field-label" for="backup_keep_days">{{ __('Keep backups for (days)') }}</label>
                    <input id="backup_keep_days" type="number" name="backup_keep_days" value="{{ old('backup_keep_days', $settings['backup_keep_days']) }}" class="w-full">
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="qr_verify_enabled" value="0"><input type="checkbox" name="qr_verify_enabled" value="1" @checked($settings['qr_verify_enabled'] === '1')> {{ __('Print QR code for online verification') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="print_show_logo" value="0"><input type="checkbox" name="print_show_logo" value="1" @checked($settings['print_show_logo'] === '1')> {{ __('Print chamber logo') }}</label>
            </div>
        </x-panel>

        <p class="text-sm text-gray-600">{{ __('Advice, tests, diagnoses, vitals, hospitals and clinics are kept in') }} <a href="{{ route('admin.lists.index') }}" class="link">{{ __('Lists') }}</a>.</p>

        <x-panel :title="__('Diagnosis templates')">
            <p class="mb-4 max-w-prose text-sm text-gray-600">{{ __('When a doctor picks a main diagnosis, the medicines, tests and advice they usually give for it are offered. This is worked out from their own finalised prescriptions; nothing is stored separately.') }}</p>
            @php($t = [
                'template_min_cases'      => [__('Prescriptions needed before suggesting'), ''],
                'template_window_months'  => [__('Count prescriptions from the last'), __('months')],
                'template_medicine_usage' => [__('Include a medicine used in at least'), '%'],
                'template_item_usage'     => [__('Include a test or advice used in at least'), '%'],
            ])
            <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($t as $key => [$label, $unit])
                    <div>
                        <label class="field-label" for="{{ $key }}">{{ $label }}</label>
                        <div class="flex items-center gap-2">
                            <input id="{{ $key }}" type="number" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}" class="w-24">
                            <span class="text-sm text-gray-600">{{ $unit }}</span>
                        </div>
                        <x-input-error :messages="$errors->get($key)" />
                    </div>
                @endforeach
            </div>
        </x-panel>

        <div class="flex justify-end"><x-btn size="lg">{{ __('Save settings') }}</x-btn></div>
    </form>

    {{-- Find doctors by clinic (who serves where comes from Lists > Clinics and from schedules) --}}
    {{-- One-line @php only: this view already uses @php(...), which a block @php would confuse --}}
    @php($short = app()->getLocale() === 'bn' ? ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহস্পতি', 'শুক্র', 'শনি'] : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'])
    @php($searched = $clinicFilter['clinic'] || $clinicFilter['clinic_q'] !== '')
    <section id="doctors-by-clinic" class="mt-8 max-w-5xl scroll-mt-6">
        <x-panel :flush="true">
            <x-slot name="title">{{ __('Find doctors by clinic') }}</x-slot>
            <form method="GET" action="{{ route('admin.settings.edit') }}#doctors-by-clinic" class="flex flex-wrap items-end gap-3 border-b border-gray-200 px-5 py-4">
                <div class="min-w-[14rem] flex-1">
                    <label class="field-label" for="clinic">{{ __('Clinic / chamber') }}</label>
                    <select id="clinic" name="clinic" class="w-full" onchange="this.form.submit()">
                        <option value="">{{ __('All clinics') }}</option>
                        @foreach ($clinicOptions as $c)
                            <option value="{{ $c->id }}" @selected($clinicFilter['clinic'] === $c->id)>{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[14rem] flex-1">
                    <label class="field-label" for="clinic_q">{{ __('Or search clinic or hospital name') }}</label>
                    <input id="clinic_q" type="search" name="clinic_q" value="{{ $clinicFilter['clinic_q'] }}" class="w-full">
                </div>
                <x-btn>{{ __('Search') }}</x-btn>
                @if ($searched)
                    <a href="{{ route('admin.settings.edit') }}#doctors-by-clinic" class="py-2 text-sm link">{{ __('Clear') }}</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>{{ __('Clinic / chamber') }}</th><th>{{ __('Doctors') }}</th></tr></thead>
                    <tbody>
                        @forelse ($clinicResults as $c)
                            <tr @class(['opacity-60' => ! $c->is_active])>
                                <td class="align-top font-medium">{{ $c->full_name }}
                                    @if ($c->address)<div class="text-xs font-normal text-gray-500">{{ $c->address }}</div>@endif</td>
                                <td class="align-top">
                                    @forelse ($c->doctors as $d)
                                        <div class="py-0.5">
                                            <a href="{{ route('schedules.index', ['doctor' => $d->id]) }}" class="link">{{ $d->name }}</a>
                                            @unless ($d->is_active)<span class="pill pill-gray ml-1">{{ __('Inactive') }}</span>@endunless
                                            @if ($s = $sittings->get($c->id . '-' . $d->id))
                                                <span class="text-xs text-gray-600">· {{ $s->map(fn ($x) => $short[$x->weekday] . ' ' . \Illuminate\Support\Str::of($x->start_time)->substr(0, 5) . '–' . \Illuminate\Support\Str::of($x->end_time)->substr(0, 5))->implode(', ') }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-gray-500">{{ __('No doctors yet') }}</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-8 text-center text-gray-500">{{ __('Nothing found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="border-t border-gray-200 px-5 py-3 text-xs text-gray-500">{{ __('Set which doctors serve at a clinic in') }} <a href="{{ route('admin.lists.index', ['type' => 'clinics']) }}" class="link">{{ __('Lists') }} → {{ __('Clinics') }}</a>.</p>
        </x-panel>
    </section>
</x-app-layout>
