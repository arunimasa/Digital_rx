@php
    $src = session()->hasOldInput() ? old() : $data;
    $config = [
        'mode'       => 'template',
        'lang'       => $lang,
        'rows'       => array_values(array_filter($src['medicines'] ?? [], fn ($r) => ! empty($r['medicine_id']))),
        'tests'      => array_values(array_filter($src['tests'] ?? [], fn ($t) => trim((string) $t) !== '')),
        'complaints' => $src['complaints'] ?? '',
        'diagnosis'  => $src['diagnosis'] ?? '',
        'advice'     => $src['advice'] ?? '',
        'urls'       => ['medicines' => route('medicines.search'), 'patients' => route('patients.search'), 'safety' => route('prescriptions.safety-check')],
    ];
    $input = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm';
    $title = $template->exists ? __('Edit template') : __('New template');
@endphp
<x-app-layout :title="$title">
    <x-slot name="header"><x-page-header :title="$title" /></x-slot>

    <form method="POST" action="{{ $template->exists ? route('templates.update', $template) : route('templates.store') }}"
          x-data="rxForm(@js($config))" class="py-6 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @csrf
        @if ($template->exists) @method('PUT') @endif
        @include('prescriptions._datalists')

        <div class="bg-white shadow-sm sm:rounded-lg p-4 grid md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <x-input-label for="name" :value="__('Template name') . ' *'" />
                <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $template->name)" required />
            </div>
            <div class="flex items-end gap-4 text-sm">
                <label class="inline-flex items-center gap-2"><input type="hidden" name="is_shared" value="0">
                    <input type="checkbox" name="is_shared" value="1" @checked(old('is_shared', $template->is_shared))> {{ __('Share with other doctors') }}</label>
                <label class="inline-flex items-center gap-1"><input type="radio" value="bn" x-model="lang"> বাংলা</label>
                <label class="inline-flex items-center gap-1"><input type="radio" value="en" x-model="lang"> EN</label>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-4 space-y-4">
                <div><label class="text-sm font-semibold">{{ __('Chief complaints') }}</label><textarea name="complaints" x-model="complaints" rows="3" class="{{ $input }}"></textarea></div>
                <div><label class="text-sm font-semibold">{{ __('Diagnosis') }}</label><textarea name="diagnosis" x-model="diagnosis" rows="2" class="{{ $input }}"></textarea></div>
                <div>
                    <div class="text-sm font-semibold">{{ __('Investigations / tests') }}</div>
                    <template x-for="(t, i) in tests" :key="t.key">
                        <div class="mt-1 flex gap-1">
                            <input type="text" :name="`tests[${i}]`" x-model="t.name" list="dl-tests" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            <button type="button" @click="removeTest(i)" class="text-gray-400 hover:text-red-600 px-1">✕</button>
                        </div>
                    </template>
                    <button type="button" @click="addTest()" class="mt-1 text-sm text-indigo-700 hover:underline">+ {{ __('Add test') }}</button>
                </div>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-2xl font-serif font-bold text-indigo-800 mb-2">℞</div>
                    <p class="text-xs text-gray-500 mb-2">{{ __('Only medicines picked from the medicine list are kept in a template.') }}</p>
                    @include('prescriptions._medicines')
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <label class="text-sm font-semibold">{{ __('Advice') }}</label>
                    <textarea name="advice" x-model="advice" rows="4" class="{{ $input }}"></textarea>
                    @foreach (['bn', 'en'] as $l)
                        <div class="mt-2 flex flex-wrap gap-1" x-show="lang === '{{ $l }}'">
                            @foreach ($advice[$l] as $a)
                                <button type="button" @click="addAdvice(@js($a))" class="px-2 py-0.5 rounded-full bg-gray-100 hover:bg-indigo-100 text-xs">+ {{ $a }}</button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <x-btn>{{ __('Save template') }}</x-btn>
            <x-btn :href="route('templates.index')" variant="secondary">{{ __('Cancel') }}</x-btn>
        </div>
    </form>
</x-app-layout>
