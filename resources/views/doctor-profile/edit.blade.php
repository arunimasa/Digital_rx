<x-app-layout :title="__('My doctor profile')">
    <x-slot name="header"><x-page-header :title="__('My doctor profile')" :subtitle="__('This is printed at the top of every prescription.')" /></x-slot>

    <form method="POST" action="{{ route('doctor-profile.update') }}" enctype="multipart/form-data" class="max-w-3xl">
        @csrf @method('PUT')
        <x-panel>
            @include('doctor-profile._fields', ['profile' => $profile])
        </x-panel>
        <div class="mt-4"><x-btn>{{ __('Save') }}</x-btn></div>
    </form>
</x-app-layout>
