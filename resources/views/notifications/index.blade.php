<x-app-layout :title="__('Notifications')">
    <x-slot name="header">
        <x-page-header :title="__('Notifications')">
            <x-slot name="actions">
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                    <x-btn variant="secondary">{{ __('Mark all as read') }}</x-btn></form>
            </x-slot>
        </x-page-header>
    </x-slot>

    <x-panel :flush="true" class="max-w-3xl">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" @class(['flex items-start gap-3 border-b border-gray-100 px-5 py-3 last:border-0 hover:bg-brand-50/50', 'bg-brand-50/60' => ! $n->read_at])>
                <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-brand-600' => ! $n->read_at, 'bg-gray-300' => $n->read_at])></span>
                <span class="min-w-0 flex-1">
                    <span @class(['block text-sm', 'font-semibold text-gray-900' => ! $n->read_at, 'text-gray-700' => $n->read_at])>{{ \App\Http\Controllers\NotificationController::text($n->data) }}</span>
                    <span class="block text-xs text-gray-500">{{ $n->created_at->diffForHumans() }}</span>
                </span>
            </a>
        @empty
            <p class="px-5 py-12 text-center text-sm text-gray-500">{{ __('No notifications yet.') }}</p>
        @endforelse
        @if ($notifications->hasPages())<div class="border-t border-gray-200 px-5 py-3">{{ $notifications->links() }}</div>@endif
    </x-panel>
</x-app-layout>
