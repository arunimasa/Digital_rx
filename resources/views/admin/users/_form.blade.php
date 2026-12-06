@php $u = $user ?? null; @endphp

<div class="space-y-4" x-data="{ role: @js(old('role', optional($u)->role ?? 'assistant')) }">
    <div>
        <x-input-label for="name" :value="__('Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', optional($u)->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', optional($u)->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="mobile" :value="__('Mobile')" />
        <x-text-input id="mobile" name="mobile" type="text" class="mt-1 block w-full" :value="old('mobile', optional($u)->mobile)" />
        <x-input-error :messages="$errors->get('mobile')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password" :value="$u ? __('New password (leave empty to keep the old one)') : __('Password')" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="role" :value="__('Role')" />
        <select id="role" name="role" x-model="role" class="mt-1 block w-full">
            @foreach (['admin', 'doctor', 'assistant'] as $r)
                <option value="{{ $r }}">{{ __(ucfirst($r)) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>

    <div x-show="role === 'assistant'" style="display: none;">
        <x-input-label for="doctor_id" :value="__('Assistant to doctor')" />
        <select id="doctor_id" name="doctor_id" class="mt-1 block w-full">
            <option value="">—</option>
            @foreach (\App\Models\User::where('role', 'doctor')->orderBy('name')->get(['id', 'name']) as $d)
                <option value="{{ $d->id }}" @selected((string) old('doctor_id', optional($u)->doctor_id) === (string) $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        <p class="field-hint">{{ __('The assistant keeps this doctor\'s appointments, schedule and fees.') }}</p>
        <x-input-error :messages="$errors->get('doctor_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="preferred_language" :value="__('Language')" />
        <select id="preferred_language" name="preferred_language" class="mt-1 block w-full">
            @foreach (['bn' => 'বাংলা', 'en' => 'English'] as $code => $label)
                <option value="{{ $code }}" @selected(old('preferred_language', optional($u)->preferred_language ?? 'bn') === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('preferred_language')" class="mt-2" />
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input id="is_active" type="checkbox" name="is_active" value="1"
               class="rounded border-gray-300" @checked(old('is_active', optional($u)->is_active ?? true))>
        <label for="is_active" class="text-sm text-gray-700">{{ __('Active (can log in)') }}</label>
    </div>

    <div x-show="role === 'doctor'" style="display: none;" class="pt-4 border-t">
        <p class="text-sm text-gray-500 mb-3">{{ __('Doctor profile (used on the prescription header)') }}</p>
        @include('doctor-profile._fields', ['profile' => optional($u)->doctorProfile])
    </div>
</div>