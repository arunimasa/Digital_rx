@if (session('status') || session('error') || session('warnings') || $errors->any())
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 space-y-2 print:hidden">
        @if (session('status'))
            <div class="p-3 rounded-md bg-green-50 border border-green-200 text-green-800 text-sm">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="p-3 rounded-md bg-red-50 border border-red-200 text-red-800 text-sm">{{ session('error') }}</div>
        @endif
        @if (session('warnings'))
            <div class="p-3 rounded-md bg-amber-50 border border-amber-300 text-amber-900 text-sm">
                <div class="font-semibold mb-1">{{ __('Safety warnings') }}</div>
                <ul class="list-disc ms-5">
                    @foreach (session('warnings') as $w)<li>{{ $w }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if ($errors->any())
            <div class="p-3 rounded-md bg-red-50 border border-red-200 text-red-800 text-sm">
                <div class="font-semibold mb-1">{{ __('Please fix the following:') }}</div>
                <ul class="list-disc ms-5">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
