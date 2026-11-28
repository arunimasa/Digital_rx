@props(['status'])
<span {{ $attributes->merge(['class' => 'inline-block px-2 py-0.5 rounded text-xs font-semibold ' . ($status === 'final' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800')]) }}>
    {{ $status === 'final' ? __('Final') : __('Draft') }}
</span>
