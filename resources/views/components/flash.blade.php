@if (session('status') || session('error') || session('warnings') || $errors->any())
    <div class="mb-5 space-y-2 print:hidden" role="status">
        @if (session('status'))
            <div class="flex gap-3 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></svg>
                <div>{{ session('status') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div class="flex gap-3 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 8v5m0 3h.01"/></svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif
        @if (session('warnings'))
            <div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <div class="font-semibold">{{ __('Safety warnings') }}</div>
                <ul class="mt-1 list-disc ms-5 space-y-0.5">
                    @foreach (session('warnings') as $w)<li>{{ $w }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <div class="font-semibold">{{ __('Please fix the following:') }}</div>
                <ul class="mt-1 list-disc ms-5 space-y-0.5">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
