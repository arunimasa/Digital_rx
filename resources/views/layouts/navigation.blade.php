@php
    $user = auth()->user();
    $roleLabel = ['admin' => __('Admin'), 'doctor' => __('Doctor'), 'assistant' => __('Assistant')][$user->role] ?? $user->role;

    // [route, active pattern, label, icon, visible]
    $main = [
        ['dashboard', 'dashboard', __('Dashboard'), 'home', true],
        ['patients.index', 'patients.*', __('Patients'), 'users', true],
        ['appointments.index', 'appointments.*', __('Appointments'), 'calendar', true],
        ['prescriptions.index', 'prescriptions.*', __('Prescriptions'), 'rx', true],
        ['templates.index', 'templates.*', __('Templates'), 'pulse', $user->hasRole('doctor', 'admin')],
        ['schedules.index', 'schedules.*', __('Schedule & fees'), 'clock', true],
        ['medicines.index', 'medicines.*', __('Medicines'), 'pill', $user->hasRole('doctor', 'admin')],
    ];
    $admin = [
        ['admin.users.index', 'admin.users.*', __('Users'), 'id'],
        ['admin.settings.edit', 'admin.settings.*', __('Settings'), 'cog'],
        ['admin.lists.index', 'admin.lists.*', __('Lists'), 'list'],
        ['admin.dose-presets.index', 'admin.dose-presets.*', __('Dose presets'), 'list'],
        ['admin.audit.index', 'admin.audit.*', __('Audit log'), 'clock'],
        ['admin.backups.index', 'admin.backups.*', __('Backup & export'), 'save'],
    ];

    $icons = [
        'home'  => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm13 9v-1a4 4 0 0 0-3-3.87M16 4.13a3 3 0 0 1 0 5.74',
        'rx'    => 'M7 20V4h5a4 4 0 0 1 0 8H7m5 0 7 8m-4-4 4-4',
        'pulse' => 'M3 12h4l3-7 4 14 3-7h4',
        'pill'  => 'M10.5 20.5 3.5 13.5a5 5 0 0 1 7-7l7 7a5 5 0 0 1-7 7ZM7 10l7 7',
        'id'    => 'M4 5h16v14H4zM8 10a2 2 0 1 0 4 0 2 2 0 0 0-4 0Zm-1 6c.5-1.5 1.8-2 3-2s2.5.5 3 2m3-6h2m-2 3h2',
        'cog'   => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7.3 7.3 0 0 0-2-1.2L14.5 3h-4l-.4 2.6a7.3 7.3 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1c.6.5 1.3.9 2 1.2l.4 2.6h4l.4-2.6c.7-.3 1.4-.7 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z',
        'list'  => 'M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01',
        'clock' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'save'  => 'M4 4h12l4 4v12H4zM8 4v5h7V4M8 20v-6h8v6',
        'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4m8-4v4m-9 7h2m3 0h2m-7 3h2',
        'bell'  => 'M6 16V11a6 6 0 1 1 12 0v5l2 2H4l2-2Zm4 4h4',
    ];
@endphp

{{-- Mobile top bar --}}
<div class="lg:hidden sticky top-0 z-40 flex items-center justify-between bg-brand-700 px-4 py-3 text-white print:hidden">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
        <span class="rx-mark !text-2xl !text-white">℞</span>
        <span class="font-semibold" style="font-stretch:110%">{{ __('Digital Rx') }}</span>
    </a>
    <button type="button" @click="nav = true" class="rounded-md p-2 hover:bg-brand-600" aria-label="{{ __('Open menu') }}">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
</div>

{{-- Backdrop on mobile --}}
<div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-40 bg-gray-950/40 lg:hidden"></div>

{{-- Sidebar --}}
<aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-brand-700 text-brand-50 transition-transform duration-200 lg:translate-x-0 print:hidden">
    <div class="flex items-center gap-3 px-5 pt-6 pb-5">
        <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-white text-brand-700"><span class="rx-mark !text-3xl">℞</span></span>
        <div class="min-w-0">
            <div class="text-lg font-bold leading-tight text-white" style="font-stretch:115%">{{ __('Digital Rx') }}</div>
            <div class="truncate text-xs text-brand-200">{{ \App\Models\Setting::get('clinic_name') }}</div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 pb-4">
        <ul class="space-y-0.5">
            @foreach ($main as [$route, $match, $label, $icon, $show])
                @continue(! $show)
                @php($on = request()->routeIs($match))
                <li>
                    <a href="{{ route($route) }}" @class([
                        'flex items-center gap-3 rounded-md px-3 py-2 text-[15px] transition-colors',
                        'bg-white text-brand-800 font-semibold' => $on,
                        'text-brand-50 hover:bg-brand-600' => ! $on,
                    ]) @if ($on) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icons[$icon] }}"/></svg>
                        {{ $label }}
                    </a>
                </li>
            @endforeach

            {{-- Notifications: the count is checked every 20 seconds; a new one also pops up --}}
            @php($on = request()->routeIs('notifications.*'))
            @php($unread = $user->unreadNotifications()->count())
            <li x-data="notifyBell({{ $unread }}, @js(route('notifications.count')))">
                <a href="{{ route('notifications.index') }}" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 text-[15px] transition-colors',
                    'bg-white text-brand-800 font-semibold' => $on,
                    'text-brand-50 hover:bg-brand-600' => ! $on,
                ]) @if ($on) aria-current="page" @endif>
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icons['bell'] }}"/></svg>
                    <span class="flex-1">{{ __('Notifications') }}</span>
                    <span x-show="count > 0" x-cloak class="min-w-[1.5rem] rounded-full bg-amber-400 px-1.5 text-center text-xs font-bold text-gray-900 tabular-nums" x-text="count"></span>
                </a>
                <template x-teleport="body">
                    <a x-show="toast" x-cloak x-transition :href="toast?.url"
                       class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-start gap-3 rounded-panel bg-brand-800 px-4 py-3 text-sm text-white shadow-xl ring-1 ring-brand-900"
                       role="status">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="{{ $icons['bell'] }}"/></svg>
                        <span x-text="toast?.text"></span>
                    </a>
                </template>
            </li>
        </ul>

        @if ($user->isAdmin())
            <div class="mt-6 mb-1 px-3 text-xs font-medium text-brand-300">{{ __('Administration') }}</div>
            <ul class="space-y-0.5">
                @foreach ($admin as [$route, $match, $label, $icon])
                    @continue(! Route::has($route))
                    @php($on = request()->routeIs($match))
                    <li>
                        <a href="{{ route($route) }}" @class([
                            'flex items-center gap-3 rounded-md px-3 py-1.5 text-sm transition-colors',
                            'bg-white text-brand-800 font-semibold' => $on,
                            'text-brand-100 hover:bg-brand-600' => ! $on,
                        ]) @if ($on) aria-current="page" @endif>
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icons[$icon] }}"/></svg>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </nav>

    <div class="border-t border-brand-600 px-4 py-4 space-y-3">
        <div class="flex rounded-md bg-brand-800 p-0.5 text-sm" role="group" aria-label="{{ __('Language') }}">
            <a href="{{ route('locale', 'bn') }}" @class(['flex-1 rounded px-2 py-1 text-center', 'bg-white text-brand-800 font-semibold' => app()->getLocale() === 'bn', 'text-brand-100 hover:text-white' => app()->getLocale() !== 'bn'])>বাংলা</a>
            <a href="{{ route('locale', 'en') }}" @class(['flex-1 rounded px-2 py-1 text-center', 'bg-white text-brand-800 font-semibold' => app()->getLocale() === 'en', 'text-brand-100 hover:text-white' => app()->getLocale() !== 'en'])>English</a>
        </div>

        <div x-data="{ open: false }" class="relative">
            <button type="button" @click="open = !open" class="flex w-full items-center gap-3 rounded-md px-2 py-1.5 text-left hover:bg-brand-600">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-500 font-semibold text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-white">{{ $user->name }}</span>
                    <span class="block text-xs text-brand-200">{{ $roleLabel }}</span>
                </span>
                <svg class="h-4 w-4 text-brand-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 15 6-6 6 6"/></svg>
            </button>
            <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.bottom
                 class="absolute bottom-full left-0 right-0 mb-2 overflow-hidden rounded-md bg-white py-1 text-sm text-gray-800 shadow-lg ring-1 ring-gray-200">
                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-gray-100">{{ __('Account & password') }}</a>
                @if ($user->isDoctor())
                    <a href="{{ route('doctor-profile.edit') }}" class="block px-4 py-2 hover:bg-gray-100">{{ __('My doctor profile') }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="block w-full px-4 py-2 text-left text-red-700 hover:bg-red-50">{{ __('Log Out') }}</button>
                </form>
            </div>
        </div>
    </div>
</aside>
