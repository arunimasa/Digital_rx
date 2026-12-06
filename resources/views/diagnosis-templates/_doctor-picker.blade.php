@if ($doctors->isNotEmpty())
    <form method="GET" class="flex items-center gap-2 text-sm">
        <label for="doctor" class="text-gray-600">{{ __('Doctor') }}</label>
        <select id="doctor" name="doctor" onchange="this.form.submit()" class="py-1.5 text-sm">
            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected($doctor?->id === $d->id)>{{ $d->name }}</option>@endforeach
        </select>
    </form>
@endif
