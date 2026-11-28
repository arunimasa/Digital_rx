<x-app-layout :title="__('Templates')">
    <x-slot name="header">
        <x-page-header :title="__('Prescription templates')">
            @if (auth()->user()->isDoctor())
                <x-slot name="actions"><x-btn :href="route('templates.create')">+ {{ __('New template') }}</x-btn></x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <p class="text-sm text-gray-600 mb-4">{{ __('Templates hold common prescriptions (e.g. "Fever – adult"). Apply one from the prescription screen, then adjust.') }}</p>
        <form method="GET" class="mb-4 flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search templates') }}" class="flex-1 border-gray-300 rounded-md shadow-sm">
            <x-btn>{{ __('Search') }}</x-btn>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr><th class="px-4 py-3">{{ __('Name') }}</th><th class="px-4 py-3">{{ __('Diagnosis') }}</th><th class="px-4 py-3">{{ __('Medicines') }}</th>
                        <th class="px-4 py-3">{{ __('Owner') }}</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody>
                @forelse ($templates as $t)
                    <tr class="border-t">
                        <td class="px-4 py-2 font-medium">{{ $t->name }} @if ($t->is_shared)<span class="text-xs text-emerald-700">({{ __('shared') }})</span>@endif</td>
                        <td class="px-4 py-2 text-gray-600 max-w-xs truncate">{{ $t->diagnosis }}</td>
                        <td class="px-4 py-2">{{ $t->medicines_count }}</td>
                        <td class="px-4 py-2">{{ $t->doctor?->name }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            @can('update', $t)
                                <a href="{{ route('templates.edit', $t) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('templates.destroy', $t) }}" class="inline" onsubmit="return confirm(@js(__('Delete this template?')))">
                                    @csrf @method('DELETE')
                                    <button class="ms-2 text-red-600 hover:underline">{{ __('Delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">{{ __('No templates yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $templates->links() }}</div>
    </div>
</x-app-layout>
