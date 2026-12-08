@props(['appointment', 'doctor' => true])
{{-- Shown on a patient while they are in the room with the doctor (appointment status "ready"). --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-brand-600 px-2.5 py-0.5 text-xs font-semibold text-white align-middle']) }}
      title="{{ __('In visit with the doctor') }}">
    <span class="relative flex h-2 w-2">
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-white opacity-75 motion-reduce:hidden"></span>
        <span class="relative inline-flex h-2 w-2 rounded-full bg-white"></span>
    </span>
    {{ __('In visit') }}@if ($doctor && $appointment->doctor) · {{ $appointment->doctor->name }}@endif
    @if ($appointment->ready_at)<span class="font-normal text-brand-100">· {{ __('since :t', ['t' => $appointment->ready_at->format('g:i A')]) }}</span>@endif
</span>
