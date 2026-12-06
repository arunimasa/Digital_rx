@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-md border border-brand-200 bg-brand-50 px-3 py-2 text-sm text-brand-900']) }}>{{ $status }}</div>
@endif
