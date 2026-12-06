{{-- One status button for an appointment row. $a, $status, $label, $variant, $extra ('fee' asks to mark the fee paid) --}}
<form method="POST" action="{{ route('appointments.status', $a) }}" class="inline-flex items-center gap-2">
    @csrf @method('PATCH')
    <input type="hidden" name="status" value="{{ $status }}">
    @if ($extra === 'fee' && $a->fee > 0)
        <label class="flex items-center gap-1 text-xs text-gray-700"><input type="checkbox" name="fee_paid" value="1" checked> {{ __('Fee paid') }}</label>
    @endif
    <x-btn :variant="$variant" size="sm">{{ $label }}</x-btn>
</form>
