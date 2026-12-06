{{-- Bangla / English choices for the medicine rows (RX-11). Typing anything else is also allowed. --}}
@foreach (['bn', 'en'] as $l)
    @foreach ($presets[$l] as $type => $options)
        <datalist id="dl-{{ $type }}-{{ $l }}">
            @foreach ($options as $o)<option value="{{ $o }}"></option>@endforeach
        </datalist>
    @endforeach
@endforeach
