<x-app-layout :title="__('Users')">
    <x-slot name="header">
        <x-page-header :title="__('Users')" :subtitle="__('Doctors write prescriptions; assistants register patients and print.')">
            <x-slot name="actions"><x-btn :href="route('admin.users.create')">+ {{ __('Add user') }}</x-btn></x-slot>
        </x-page-header>
    </x-slot>

    <x-panel :flush="true">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('BMDC no') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr @class(['opacity-60' => ! $user->is_active])>
                            <td class="font-medium text-gray-900">{{ $user->name }}</td>
                            <td class="text-gray-600">{{ $user->email }}</td>
                            <td>{{ __(ucfirst($user->role)) }}</td>
                            <td><span class="pill {{ $user->is_active ? 'pill-green' : 'pill-gray' }}">{{ $user->is_active ? __('Active') : __('Disabled') }}</span></td>
                            <td class="tabular-nums">{{ $user->doctorProfile?->bmdc_no }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="text-sm link">{{ __('Edit') }}</a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                                            @csrf @method('PATCH')
                                            <button class="text-sm text-gray-600 hover:text-gray-900 hover:underline">{{ $user->is_active ? __('Disable') : __('Enable') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="border-t border-gray-200 px-5 py-3">{{ $users->links() }}</div>@endif
    </x-panel>
</x-app-layout>
