<x-app-layout :title="__('New patient')">
    <x-slot name="header"><x-page-header :title="__('New patient')" /></x-slot>
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('patients.store') }}" class="panel p-6">
            @csrf
            <p class="text-sm text-gray-500 mb-4">{{ __('The patient ID is created automatically when you save.') }}</p>
            @include('patients._form')
            <div class="mt-6 flex flex-wrap gap-3">
                <x-btn>{{ __('Save') }}</x-btn>
                @if (auth()->user()->isDoctor())
                    <x-btn name="next" value="prescribe" variant="success">{{ __('Save & write prescription') }}</x-btn>
                @endif
                <x-btn :href="route('patients.index')" variant="secondary">{{ __('Cancel') }}</x-btn>
            </div>
        </form>
    </div>
</x-app-layout>
