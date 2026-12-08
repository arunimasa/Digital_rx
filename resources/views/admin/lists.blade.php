<x-app-layout :title="__('Lists')">
    @php
        $loc = app()->getLocale();
        $tabs = [
            'diagnoses' => __('Diagnoses'), 'tests' => __('Tests'), 'advices' => __('Advice'),
            'vitals' => __('Vitals'), 'hospitals' => __('Hospitals'), 'clinics' => __('Clinics'),
        ];
        // name => [label, input type, width class]
        $fields = [
            'diagnoses' => ['name_en' => ['English', 'text', 'w-full min-w-[11rem]'], 'name_bn' => ['বাংলা', 'text', 'w-full min-w-[10rem]'], 'icd10' => ['ICD-10', 'text', 'w-20']],
            'tests'     => ['name' => [__('Name'), 'text', 'w-full min-w-[14rem]'], 'sort_order' => [__('Order'), 'number', 'w-20']],
            'advices'   => ['text' => [__('Advice'), 'text', 'w-full min-w-[18rem]'], 'language' => [__('Language'), 'language', 'w-28'], 'sort_order' => [__('Order'), 'number', 'w-20']],
            'vitals'    => ['name_en' => ['English', 'text', 'w-full min-w-[7rem]'], 'name_bn' => ['বাংলা', 'text', 'w-full min-w-[7rem]'], 'unit' => [__('Unit'), 'text', 'w-20'],
                            'kind' => [__('Type'), 'kind', 'w-28'], 'min_value' => [__('Min'), 'number', 'w-20'], 'max_value' => [__('Max'), 'number', 'w-20'], 'sort_order' => [__('Order'), 'number', 'w-20']],
            'hospitals' => ['name' => [__('Name'), 'text', 'w-full min-w-[12rem]'], 'address' => [__('Address'), 'text', 'w-full min-w-[14rem]'], 'phone' => [__('Phone'), 'text', 'w-32']],
            'clinics'   => ['hospital_id' => [__('Hospital'), 'hospital', 'w-full min-w-[10rem]'], 'name' => [__('Clinic / chamber'), 'text', 'w-full min-w-[10rem]'],
                            'address' => [__('Room / address'), 'text', 'w-full min-w-[12rem]'], 'phone' => [__('Phone'), 'text', 'w-32'],
                            'doctor_ids' => [__('Doctors'), 'doctors', 'min-w-[11rem]']],
        ][$type];
        $hints = [
            'diagnoses' => __('Doctors pick diagnoses on the prescription; the first is the main one. A doctor can also add a missing one while writing.'),
            'tests'     => __('Investigations a doctor can advise.'),
            'advices'   => __('Advice lines in Bangla and English. The prescription shows the ones in its print language.'),
            'vitals'    => __('Shown under On examination. Type "BP" takes values like 120/80; Min and Max check typing mistakes.'),
            'hospitals' => __('Hospitals or diagnostic centres where doctors sit.'),
            'clinics'   => __('The chamber or room inside a hospital, and the doctors who serve there. Schedules and prescriptions pick a clinic.'),
        ];
        $hasUsage = in_array($type, ['diagnoses', 'tests', 'advices'], true);
        // The value a row shows for a field; for "doctors" the ids of the clinic's doctors
        $valueOf = fn ($item, $name, $kind) => $kind === 'doctors'
            ? $item->doctors->pluck('id')->all()
            : ($item->{$name} === null ? '' : (is_float($item->{$name}) ? $item->{$name} + 0 : $item->{$name}));
        $input = function ($name, $kind, $value, $form, $width) use ($hospitals, $doctors) {
            $attr = 'name="' . $name . '"' . ($form ? ' form="' . $form . '"' : '');
            return match ($kind) {
                'language' => '<select ' . $attr . ' class="py-1 text-sm ' . $width . '">'
                    . '<option value="bn"' . ($value === 'bn' ? ' selected' : '') . '>বাংলা</option>'
                    . '<option value="en"' . ($value === 'en' ? ' selected' : '') . '>English</option></select>',
                'kind' => '<select ' . $attr . ' class="py-1 text-sm ' . $width . '">'
                    . collect(['number' => __('Number'), 'bp' => 'BP', 'text' => __('Text')])->map(fn ($l, $k) => '<option value="' . $k . '"' . ($value === $k ? ' selected' : '') . '>' . e($l) . '</option>')->implode('')
                    . '</select>',
                'hospital' => '<select ' . $attr . ' class="py-1 text-sm ' . $width . '"><option value="">—</option>'
                    . $hospitals->map(fn ($h) => '<option value="' . $h->id . '"' . ((string) $value === (string) $h->id ? ' selected' : '') . '>' . e($h->name) . '</option>')->implode('')
                    . '</select>',
                'doctors' => (function () use ($attr, $form, $value, $width, $doctors) {
                    $on = array_map('intval', array_filter((array) $value));
                    $boxes = $doctors->map(fn ($d) => '<label class="flex items-center gap-2 py-0.5 text-sm"><input type="checkbox" ' . str_replace('name="doctor_ids"', 'name="doctor_ids[]"', $attr)
                        . ' value="' . $d->id . '"' . (in_array($d->id, $on, true) ? ' checked' : '') . '> ' . e($d->name)
                        . ($d->is_active ? '' : ' <span class="text-xs text-gray-400">(' . e(__('Inactive')) . ')</span>') . '</label>')->implode('');
                    if ($doctors->isEmpty()) {
                        $boxes = '<p class="text-sm text-gray-500">' . e(__('No doctors yet')) . '</p>';
                    }
                    if (! $form) { // the Add form: show the list open
                        return '<div class="max-h-48 overflow-y-auto rounded-md border border-gray-300 bg-white px-3 py-2">' . $boxes . '</div>';
                    }
                    $names = $doctors->whereIn('id', $on)->pluck('name');
                    $label = $names->isEmpty() ? __('None') : $names->implode(', ');
                    return '<details class="' . $width . '"><summary class="cursor-pointer select-none text-sm text-gray-700">' . e($label) . '</summary>'
                        . '<div class="mt-1 max-h-48 overflow-y-auto rounded-md border border-gray-200 bg-white px-2 py-1">' . $boxes . '</div></details>';
                })(),
                default => '<input type="' . ($kind === 'number' ? 'number" step="any' : 'text') . '" ' . $attr . ' value="' . e($value) . '" class="py-1 text-sm ' . $width . '">',
            };
        };
    @endphp

    <x-slot name="header">
        <x-page-header :title="__('Lists')" :subtitle="__('What the prescription screen picks from. Turn a row off instead of deleting it; old prescriptions keep their names.')" />
    </x-slot>

    <div class="space-y-5">
        <nav class="flex flex-wrap gap-1 border-b border-gray-200" aria-label="{{ __('Lists') }}">
            @foreach ($tabs as $k => $label)
                <a href="{{ route('admin.lists.index', ['type' => $k]) }}"
                   @class(['-mb-px border-b-2 px-4 py-2 text-sm font-semibold',
                           'border-brand-600 text-brand-800' => $type === $k,
                           'border-transparent text-gray-500 hover:text-gray-800' => $type !== $k])
                   @if ($type === $k) aria-current="page" @endif>
                    {{ $label }} <span class="ml-1 text-xs font-normal text-gray-500">{{ \App\Support\Fmt::num($counts[$k], $loc) }}</span>
                </a>
            @endforeach
        </nav>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <x-panel :flush="true">
                <x-slot name="title">{{ $tabs[$type] }}</x-slot>
                <x-slot name="actions">
                    <form method="GET" class="flex gap-2">
                        <input type="hidden" name="type" value="{{ $type }}">
                        <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search') }}" class="w-48 py-1.5 text-sm">
                    </form>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                @foreach ($fields as [$label]) <th>{{ $label }}</th> @endforeach
                                @if ($hasUsage)<th class="text-right">{{ __('Used') }}</th>@endif
                                <th>{{ __('Active') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr @class(['opacity-60' => ! $item->is_active])>
                                    @foreach ($fields as $name => [$label, $kind, $width])
                                        <td @class(['align-top' => $kind === 'doctors'])>{!! $input($name, $kind, $valueOf($item, $name, $kind), 'r' . $item->id, $width) !!}</td>
                                    @endforeach
                                    @if ($hasUsage)<td class="text-right tabular-nums text-gray-600">{{ \App\Support\Fmt::num($item->prescriptions_count, $loc) }}</td>@endif
                                    <td><input form="r{{ $item->id }}" type="checkbox" name="is_active" value="1" @checked($item->is_active) aria-label="{{ __('Active') }}"></td>
                                    <td><x-btn form="r{{ $item->id }}" variant="ghost" size="sm">{{ __('Save') }}</x-btn></td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($fields) + 3 }}" class="py-8 text-center text-gray-500">{{ __('Nothing found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @foreach ($items as $item)
                        <form method="POST" action="{{ route('admin.lists.update', [$type, $item->id]) }}" id="r{{ $item->id }}" class="hidden">@csrf @method('PUT')</form>
                    @endforeach
                </div>
                @if ($items->hasPages())<div class="border-t border-gray-200 px-5 py-3">{{ $items->links() }}</div>@endif
            </x-panel>

            <x-panel :title="__('Add')" class="self-start">
                <p class="mb-4 text-sm text-gray-600">{{ $hints[$type] }}</p>
                <form method="POST" action="{{ route('admin.lists.store', $type) }}" class="space-y-3">
                    @csrf
                    @foreach ($fields as $name => [$label, $kind])
                        <div>
                            <label class="field-label" for="new-{{ $name }}">{{ $label }}</label>
                            {!! str_replace('name="' . $name . '"', 'id="new-' . $name . '" name="' . $name . '"', $input($name, $kind, old($name, $kind === 'language' ? app()->getLocale() : ($kind === 'kind' ? 'number' : '')), null, 'w-full')) !!}
                            <x-input-error :messages="$errors->get($name)" />
                        </div>
                    @endforeach
                    <x-btn class="w-full">{{ __('Add') }}</x-btn>
                </form>
            </x-panel>
        </div>
    </div>
</x-app-layout>
