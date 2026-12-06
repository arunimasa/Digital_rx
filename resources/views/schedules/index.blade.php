<x-app-layout :title="__('Schedule & fees')">
    @php
        $loc = app()->getLocale();
        $days = $loc === 'bn'
            ? ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার']
            : ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $short = $loc === 'bn' ? ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহস্পতি', 'শুক্র', 'শনি'] : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $order = [6, 0, 1, 2, 3, 4, 5]; // the week starts on Saturday here
        $hm = fn ($t) => $t ? substr($t, 0, 5) : '';
        $byDay = $schedules->groupBy('weekday');
    @endphp

    <x-slot name="header">
        <x-page-header :title="__('Schedule & fees')" :subtitle="__('When the doctor sits, where, how many serials, and the visit fees. Booking fills the fee from here.')">
            @if ($doctors->count() > 1)
                <x-slot name="actions">
                    <form method="GET" class="flex items-center gap-2 text-sm">
                        <label for="doctor" class="text-gray-600">{{ __('Doctor') }}</label>
                        <select id="doctor" name="doctor" onchange="this.form.submit()" class="py-1.5 text-sm">
                            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected($doctor?->id === $d->id)>{{ $d->name }}</option>@endforeach
                        </select>
                    </form>
                </x-slot>
            @endif
        </x-page-header>
    </x-slot>

    @if (! $doctor)
        <x-panel><p class="text-sm text-gray-700">{{ auth()->user()->isAssistant() ? __('You are not linked to a doctor yet. Ask the admin to choose your doctor in Users.') : __('No doctor accounts yet.') }}</p></x-panel>
    @else
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <x-panel :flush="true" :title="$doctor->name">
                <div class="divide-y divide-gray-100">
                    @foreach ($order as $wd)
                        <div class="grid gap-3 px-5 py-3 md:grid-cols-[8rem_1fr]">
                            <div class="pt-1.5 text-sm font-semibold text-gray-800">{{ $days[$wd] }}</div>
                            <div class="space-y-2">
                                @forelse ($byDay->get($wd, collect()) as $s)
                                    <form method="POST" action="{{ route('schedules.update', $s) }}" @class(['flex flex-wrap items-end gap-2 rounded-md p-2 ring-1', 'bg-white ring-gray-200' => $s->is_active, 'bg-gray-50 ring-gray-200 opacity-70' => ! $s->is_active])>
                                        @csrf @method('PUT')
                                        <input type="hidden" name="weekday" value="{{ $wd }}">
                                        <div>
                                            <label class="text-[0.7rem] text-gray-500">{{ __('Clinic / chamber') }}</label>
                                            <select name="clinic_id" class="block w-48 py-1 text-sm">
                                                <option value="">—</option>
                                                @foreach ($clinics as $c)<option value="{{ $c->id }}" @selected($s->clinic_id === $c->id)>{{ $c->full_name }}</option>@endforeach
                                            </select>
                                        </div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('From') }}</label><input type="time" name="start_time" value="{{ $hm($s->start_time) }}" class="block py-1 text-sm"></div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('To') }}</label><input type="time" name="end_time" value="{{ $hm($s->end_time) }}" class="block py-1 text-sm"></div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('Max serials') }}</label><input type="number" min="1" name="max_patients" value="{{ $s->max_patients }}" class="block w-20 py-1 text-sm"></div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('New') }} ৳</label><input type="number" min="0" name="new_fee" value="{{ $s->new_fee + 0 }}" class="block w-20 py-1 text-sm"></div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('Follow-up') }} ৳</label><input type="number" min="0" name="follow_up_fee" value="{{ $s->follow_up_fee + 0 }}" class="block w-20 py-1 text-sm"></div>
                                        <div><label class="text-[0.7rem] text-gray-500">{{ __('Report') }} ৳</label><input type="number" min="0" name="report_fee" value="{{ $s->report_fee + 0 }}" class="block w-20 py-1 text-sm"></div>
                                        <label class="flex items-center gap-1.5 pb-1.5 text-xs"><input type="checkbox" name="is_active" value="1" @checked($s->is_active)> {{ __('On') }}</label>
                                        <x-btn size="sm" variant="secondary">{{ __('Save') }}</x-btn>
                                        <button type="submit" form="del-{{ $s->id }}" class="pb-1.5 text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('schedules.destroy', $s) }}" id="del-{{ $s->id }}" class="hidden" onsubmit="return confirm(this.dataset.msg)" data-msg="{{ __('Remove this sitting?') }}">@csrf @method('DELETE')</form>
                                @empty
                                    <p class="pt-1.5 text-sm text-gray-400">{{ __('Off') }}</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-panel>

            <x-panel :title="__('Add a sitting')" class="self-start">
                <form method="POST" action="{{ route('schedules.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
                    <fieldset>
                        <legend class="field-label">{{ __('Days') }}</legend>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($order as $wd)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="weekdays[]" value="{{ $wd }}" class="peer sr-only" @checked(in_array((string) $wd, old('weekdays', []), true))>
                                    <span class="chip peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $short[$wd] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('weekdays')" />
                    </fieldset>
                    <div>
                        <label class="field-label" for="s-clinic">{{ __('Clinic / chamber') }}</label>
                        <select id="s-clinic" name="clinic_id" class="w-full text-sm">
                            <option value="">—</option>
                            @foreach ($clinics as $c)<option value="{{ $c->id }}" @selected((string) old('clinic_id') === (string) $c->id)>{{ $c->full_name }}</option>@endforeach
                        </select>
                        @if ($clinics->isEmpty())<p class="field-hint">{{ __('The admin adds hospitals and clinics in Lists.') }}</p>@endif
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="field-label" for="s-from">{{ __('From') }}</label><input id="s-from" type="time" name="start_time" value="{{ old('start_time', '17:00') }}" class="w-full text-sm"></div>
                        <div><label class="field-label" for="s-to">{{ __('To') }}</label><input id="s-to" type="time" name="end_time" value="{{ old('end_time', '21:00') }}" class="w-full text-sm"></div>
                    </div>
                    <div><label class="field-label" for="s-max">{{ __('Max serials') }}</label><input id="s-max" type="number" min="1" name="max_patients" value="{{ old('max_patients') }}" class="w-32 text-sm"></div>
                    <x-input-error :messages="$errors->get('end_time')" />
                    <div class="grid grid-cols-3 gap-2">
                        <div><label class="field-label" for="s-new">{{ __('New') }} ৳</label><input id="s-new" type="number" min="0" name="new_fee" value="{{ old('new_fee', 800) }}" class="w-full text-sm"></div>
                        <div><label class="field-label" for="s-fu">{{ __('Follow-up') }} ৳</label><input id="s-fu" type="number" min="0" name="follow_up_fee" value="{{ old('follow_up_fee', 500) }}" class="w-full text-sm"></div>
                        <div><label class="field-label" for="s-rep">{{ __('Report') }} ৳</label><input id="s-rep" type="number" min="0" name="report_fee" value="{{ old('report_fee', 300) }}" class="w-full text-sm"></div>
                    </div>
                    <x-btn class="w-full">{{ __('Add sitting') }}</x-btn>
                </form>
            </x-panel>
        </div>
    @endif
</x-app-layout>
