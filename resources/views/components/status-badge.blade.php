@props(['status'])
@php
    // [pill class, dot class, label]
    $map = [
        'final'     => ['pill-green', 'bg-brand-600', __('Final')],
        'draft'     => ['pill-amber', 'bg-amber-500', __('Draft')],
        'booked'    => ['pill-gray', 'bg-gray-400', __('Booked')],
        'arrived'   => ['pill-amber', 'bg-amber-500', __('Arrived')],
        'ready'     => ['pill-green', 'bg-brand-600 animate-pulse motion-reduce:animate-none', __('With doctor')],
        'seen'      => ['pill-green', 'bg-brand-600', __('Prescribed')],
        'done'      => ['pill-gray', 'bg-brand-700', __('Done')],
        'cancelled' => ['pill-red', 'bg-red-500', __('Cancelled')],
    ];
    [$pill, $dot, $label] = $map[$status] ?? ['pill-gray', 'bg-gray-400', $status];
@endphp
<span {{ $attributes->merge(['class' => 'pill ' . $pill]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ $label }}
</span>
