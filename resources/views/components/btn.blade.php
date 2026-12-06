@props(['href' => null, 'variant' => 'primary', 'size' => 'md'])
@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-semibold whitespace-nowrap transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-50 disabled:pointer-events-none';
    $sizes = ['sm' => 'px-2.5 py-1 text-xs', 'md' => 'px-4 py-2 text-sm', 'lg' => 'px-5 py-2.5 text-base'];
    $variants = [
        'primary'   => 'bg-brand-600 text-white hover:bg-brand-700 focus-visible:outline-brand-600',
        'success'   => 'bg-brand-600 text-white hover:bg-brand-700 focus-visible:outline-brand-600',
        'secondary' => 'bg-white text-gray-800 border border-gray-300 hover:border-brand-400 hover:bg-brand-50 focus-visible:outline-brand-600',
        'ghost'     => 'text-brand-700 hover:bg-brand-50 focus-visible:outline-brand-600',
        'danger'    => 'bg-red-600 text-white hover:bg-red-700 focus-visible:outline-red-600',
        'link'      => 'text-brand-700 hover:underline px-0 py-0',
    ];
    $class = $base . ' ' . ($variant === 'link' ? 'text-sm' : $sizes[$size]) . ' ' . $variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $class]) }}>{{ $slot }}</button>
@endif
