<x-app-layout :title="__('Profile')">
    <x-slot name="header"><x-page-header :title="__('Profile')" :subtitle="__('Your sign-in details.')" /></x-slot>

    <div class="grid max-w-5xl gap-5 lg:grid-cols-2">
        <x-panel>@include('profile.partials.update-profile-information-form')</x-panel>
        <x-panel>@include('profile.partials.update-password-form')</x-panel>
    </div>
</x-app-layout>
