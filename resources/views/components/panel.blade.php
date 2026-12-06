@props(['title' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'panel']) }}>
    @if ($title || isset($actions))
        <div class="panel-head">
            <h2 class="section-title">{{ $title }}</h2>
            @isset($actions)<div class="flex items-center gap-2 text-sm">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div @class(['panel-body' => ! $flush])>{{ $slot }}</div>
</section>
