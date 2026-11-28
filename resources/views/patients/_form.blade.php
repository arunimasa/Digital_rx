@php($input = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm')
<div class="grid sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <x-input-label for="name" :value="__('Name') . ' *'" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $patient->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="age" :value="__('Age')" />
        <div class="flex gap-2">
            <input id="age" name="age" type="number" min="0" max="150" value="{{ old('age', $patient->age) }}" class="{{ $input }}">
            <select name="age_unit" class="{{ $input }} w-32">
                @foreach (['years' => __('Years'), 'months' => __('Months'), 'days' => __('Days')] as $k => $v)
                    <option value="{{ $k }}" @selected(old('age_unit', $patient->age_unit ?? 'years') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <x-input-error :messages="$errors->get('age')" class="mt-1" />
    </div>
    <div>
        <x-input-label :value="__('Sex') . ' *'" />
        <div class="mt-2 flex gap-4 text-sm">
            @foreach (['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')] as $k => $v)
                <label class="inline-flex items-center gap-1">
                    <input type="radio" name="sex" value="{{ $k }}" @checked(old('sex', $patient->sex) === $k) class="border-gray-300"> {{ $v }}
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('sex')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="mobile" :value="__('Mobile')" />
        <x-text-input id="mobile" name="mobile" type="tel" class="mt-1 block w-full" :value="old('mobile', $patient->mobile)" placeholder="01XXXXXXXXX" />
        <x-input-error :messages="$errors->get('mobile')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="allergies" :value="__('Allergies')" />
        <x-text-input id="allergies" name="allergies" class="mt-1 block w-full border-red-200" :value="old('allergies', $patient->exists ? $patient->allergy_list : '')"
                      :placeholder="__('e.g. Penicillin, Sulfa, Diclofenac')" />
        <p class="text-xs text-gray-500 mt-1">{{ __('Separate with commas. Used for allergy warnings while prescribing.') }}</p>
        <x-input-error :messages="$errors->get('allergies')" class="mt-1" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="address" :value="__('Address')" />
        <textarea id="address" name="address" rows="2" class="{{ $input }}">{{ old('address', $patient->address) }}</textarea>
    </div>
</div>
