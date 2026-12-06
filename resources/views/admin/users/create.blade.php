<x-app-layout :title="__('Add user')">
    <x-slot name="header"><x-page-header :title="__('Add user')" /></x-slot>

    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" class="max-w-3xl">
        @csrf
        <x-panel>
            @include('admin.users._form')
        </x-panel>
        <div class="mt-4 flex items-center gap-3">
            <x-btn>{{ __('Save') }}</x-btn>
            <x-btn :href="route('admin.users.index')" variant="ghost">{{ __('Cancel') }}</x-btn>
        </div>
    </form>
</x-app-layout>
