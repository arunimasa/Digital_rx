{{-- Bangla / English choices for the medicine rows (RX-11). Typing anything else is also allowed. --}}
@foreach (['bn', 'en'] as $l)
    @foreach ($presets[$l] as $type => $options)
        <datalist id="dl-{{ $type }}-{{ $l }}">
            @foreach ($options as $o)<option value="{{ $o }}"></option>@endforeach
        </datalist>
    @endforeach
@endforeach
<datalist id="dl-tests">
    @foreach ($testList as $t)<option value="{{ $t }}"></option>@endforeach
</datalist>
