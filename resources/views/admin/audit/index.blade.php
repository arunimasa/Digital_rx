<x-app-layout :title="__('Audit log')">
    <x-slot name="header"><x-page-header :title="__('Audit log')" /></x-slot>

    <div >
        <form method="GET" class="panel p-4 mb-4 grid sm:grid-cols-3 lg:grid-cols-6 gap-3 text-sm">
            <select name="user_id" class="text-sm"><option value="">{{ __('All users') }}</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select>
            <select name="event" class="text-sm"><option value="">{{ __('All events') }}</option>
                @foreach ($events as $e)<option value="{{ $e }}" @selected(request('event') === $e)>{{ __(ucfirst(str_replace('_', ' ', $e))) }}</option>@endforeach</select>
            <select name="type" class="text-sm"><option value="">{{ __('All records') }}</option>
                @foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="text-sm">
            <input type="date" name="to" value="{{ request('to') }}" class="text-sm">
            <x-btn>{{ __('Filter') }}</x-btn>
        </form>

        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>{{ __('Time') }}</th><th>{{ __('User') }}</th><th>{{ __('Event') }}</th>
                        <th>{{ __('Record') }}</th><th>{{ __('Changes') }}</th><th>IP</th></tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? '—' }}</td>
                        <td><span class="pill {{ ['deleted' => 'pill-red', 'created' => 'pill-green', 'finalized' => 'pill-green'][$log->event] ?? 'pill-gray' }}">{{ __(ucfirst(str_replace('_', ' ', $log->event))) }}</span></td>
                        <td class="whitespace-nowrap">{{ $log->model_name }} #{{ $log->auditable_id }}</td>
                        <td class="text-xs">
                            @php($keys = array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? []))))
                            @foreach (array_slice($keys, 0, 12) as $k)
                                <div><span class="text-gray-500">{{ $k }}:</span>
                                    @if (isset($log->old_values[$k]))<span class="line-through text-red-700">{{ \Illuminate\Support\Str::limit(is_scalar($log->old_values[$k]) ? (string) $log->old_values[$k] : json_encode($log->old_values[$k]), 60) }}</span>@endif
                                    @if (isset($log->new_values[$k]))<span class="text-emerald-800">{{ \Illuminate\Support\Str::limit(is_scalar($log->new_values[$k]) ? (string) $log->new_values[$k] : json_encode($log->new_values[$k]), 60) }}</span>@endif
                                </div>
                            @endforeach
                            @if (count($keys) > 12)<div class="text-gray-400">+{{ count($keys) - 12 }}</div>@endif
                        </td>
                        <td class="text-xs text-gray-500">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('No entries.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
