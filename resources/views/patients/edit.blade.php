<x-app-layout :title="__('Edit patient')">
    <x-slot name="header"><x-page-header :title="__('Edit patient') . ' · ' . $patient->patient_code" /></x-slot>
    <div class="py-6 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('patients.update', $patient) }}" class="bg-white shadow-sm sm:rounded-lg p-6">
            @csrf @method('PUT')
            @include('patients._form')
            <div class="mt-6 flex gap-3">
                <x-btn>{{ __('Save') }}</x-btn>
                <x-btn :href="route('patients.show', $patient)" variant="secondary">{{ __('Cancel') }}</x-btn>
            </div>
        </form>
        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('patients.destroy', $patient) }}" class="mt-4 text-right"
                  onsubmit="return confirm(@js(__('Delete this patient?')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">{{ __('Delete patient') }}</button>
            </form>
        @endif
    </div>
</x-app-layout>
