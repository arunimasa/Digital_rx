<x-app-layout :title="__('Backup & export')">
    <x-slot name="header"><x-page-header :title="__('Backup & export')" /></x-slot>

    <div class="max-w-5xl space-y-6">
        <section class="panel p-5 space-y-3">
            <h3 class="font-semibold text-gray-800">{{ __('Database backup') }}</h3>
            <p class="text-sm text-gray-600">{{ __('A full copy of the database (.sql.gz). A backup is also made automatically every night at 11:30 PM when the scheduler is set up. Copy backups to a USB drive or cloud folder regularly.') }}</p>
            <form method="POST" action="{{ route('admin.backups.store') }}" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <x-btn x-bind:disabled="busy">{{ __('Create backup now') }}</x-btn>
            </form>
            <table class="data-table">
                <thead><tr><th>{{ __('File') }}</th><th>{{ __('Date') }}</th><th>{{ __('Size') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($backups as $b)
                    <tr>
                        <td class="tabular-nums text-xs">{{ $b['name'] }}</td>
                        <td>{{ \Carbon\Carbon::createFromTimestamp($b['time'])->format('d M Y H:i') }}</td>
                        <td>{{ number_format($b['size'] / 1024, 1) }} KB</td>
                        <td class="text-right"><a href="{{ route('admin.backups.download', $b['name']) }}" class="link">{{ __('Download') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">{{ __('No backups yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <section class="panel p-5 space-y-3">
            <h3 class="font-semibold text-gray-800">{{ __('Data export (Excel)') }}</h3>
            <div class="flex flex-wrap gap-3">
                <x-btn :href="route('admin.export', 'patients')" variant="secondary">{{ __('Patients') }}</x-btn>
                <x-btn :href="route('admin.export', 'medicines')" variant="secondary">{{ __('Medicines') }}</x-btn>
            </div>
            <form method="GET" action="{{ route('admin.export', 'prescriptions') }}" class="flex flex-wrap items-end gap-3 text-sm">
                <div><label class="text-xs text-gray-500">{{ __('From') }}</label><input type="date" name="from" class="block text-sm"></div>
                <div><label class="text-xs text-gray-500">{{ __('To') }}</label><input type="date" name="to" class="block text-sm"></div>
                <x-btn variant="secondary">{{ __('Prescriptions') }}</x-btn>
            </form>
        </section>
    </div>
</x-app-layout>
