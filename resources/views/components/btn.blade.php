@props(['href' => null, 'variant' => 'primary', 'size' => 'md'])
@php
    $base = 'inline-flex items-center justify-center gap-1 rounded-md font-semibold transition focus:outline-none focus:ring-2 focus:ring-offset-1 disabled:opacity-50';
    $sizes = ['sm' => 'px-2.5 py-1 text-xs', 'md' => 'px-4 py-2 text-sm'];
    $variants = [
        'primary'   => 'bg-indigo-600 text-white hover:bg-indigo-700 focus:ring-indigo-500',
        'success'   => 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500',
        'secondary' => 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50 focus:ring-indigo-500',
        'danger'    => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
        'link'      => 'text-indigo-700 hover:underline',
    ];
    $class = $base . ' ' . $sizes[$size] . ' ' . $variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $class]) }}>{{ $slot }}</button>
@endif
