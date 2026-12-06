<x-app-layout :title="__('Edit user')">
    <x-slot name="header"><x-page-header :title="__('Edit user')" :subtitle="$user->name . ' · ' . $user->email" /></x-slot>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data" class="max-w-3xl">
        @csrf @method('PUT')
        <x-panel>
            @include('admin.users._form')
        </x-panel>
        <div class="mt-4 flex items-center gap-3">
            <x-btn>{{ __('Save') }}</x-btn>
            <x-btn :href="route('admin.users.index')" variant="ghost">{{ __('Cancel') }}</x-btn>
        </div>
    </form>
</x-app-layout>
