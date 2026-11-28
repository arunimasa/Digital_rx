<x-app-layout :title="$medicine->exists ? __('Edit medicine') : __('Add medicine')">
    <x-slot name="header"><x-page-header :title="$medicine->exists ? __('Edit medicine') : __('Add medicine')" /></x-slot>

    <div class="py-6 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ $medicine->exists ? route('medicines.update', $medicine) : route('medicines.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
            @csrf
            @if ($medicine->exists) @method('PUT') @endif

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="brand_name" :value="__('Brand name') . ' *'" />
                    <x-text-input id="brand_name" name="brand_name" class="mt-1 block w-full" :value="old('brand_name', $medicine->brand_name)" required autofocus />
                    <x-input-error :messages="$errors->get('brand_name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="generic_name" :value="__('Generic')" />
                    <x-text-input id="generic_name" name="generic_name" list="generic-list" class="mt-1 block w-full" :value="old('generic_name', $medicine->generic?->name)" />
                    <datalist id="generic-list">@foreach ($generics as $g)<option value="{{ $g }}">@endforeach</datalist>
                    <p class="text-xs text-gray-500 mt-1">{{ __('Used for allergy and duplicate warnings.') }}</p>
                </div>
                <div>
                    <x-input-label for="strength" :value="__('Strength')" />
                    <x-text-input id="strength" name="strength" class="mt-1 block w-full" :value="old('strength', $medicine->strength)" placeholder="500 mg" />
                </div>
                <div>
                    <x-input-label for="dosage_form" :value="__('Form')" />
                    <x-text-input id="dosage_form" name="dosage_form" list="form-list" class="mt-1 block w-full" :value="old('dosage_form', $medicine->dosage_form)" placeholder="Tablet" />
                    <datalist id="form-list">@foreach ($forms as $f)<option value="{{ $f }}">@endforeach</datalist>
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="company_name" :value="__('Company')" />
                    <x-text-input id="company_name" name="company_name" list="company-list" class="mt-1 block w-full" :value="old('company_name', $medicine->company?->name)" />
                    <datalist id="company-list">@foreach ($companies as $c)<option value="{{ $c }}">@endforeach</datalist>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $medicine->is_active))>
                {{ __('Active (shown in autocomplete)') }}
            </label>

            <div class="flex gap-3">
                <x-btn>{{ __('Save') }}</x-btn>
                <x-btn :href="route('medicines.index')" variant="secondary">{{ __('Cancel') }}</x-btn>
            </div>
        </form>

        @if ($medicine->exists)
            <form method="POST" action="{{ route('medicines.destroy', $medicine) }}" class="mt-4 text-right" onsubmit="return confirm(@js(__('Delete this medicine? Old prescriptions are not affected.')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">{{ __('Delete medicine') }}</button>
            </form>
        @endif
    </div>
</x-app-layout>
