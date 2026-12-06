{{-- Chip picker for diagnoses, tests or advice. Needs the rxForm Alpine scope. $kind = 'diagnoses' | 'tests' | 'advices' --}}
@php
    $isDx = $kind === 'diagnoses';
    $placeholder = ['diagnoses' => __('Type a diagnosis…'), 'tests' => __('Type or pick a test…'), 'advices' => __('Type or pick advice…')][$kind];
    $addTo = ['diagnoses' => __('to the diagnosis list'), 'tests' => __('to the test list'), 'advices' => __('to the advice list')][$kind];
    $chip = "'bg-brand-50 text-brand-900 ring-1 ring-brand-200'";
@endphp
<div class="relative" @click.outside="pick.{{ $kind }}.open = false">
    <template x-for="id in {{ $kind }}" :key="id">
        <input type="hidden" name="{{ $kind }}[]" :value="id">
    </template>

    <div class="flex min-h-[2.5rem] flex-wrap items-center gap-1.5 rounded-md border border-gray-300 bg-white px-2 py-1.5 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/25"
         @click="$refs.{{ $kind }}Input.focus()">
        <template x-for="(id, n) in {{ $kind }}" :key="id">
            <span class="inline-flex max-w-full items-center gap-1 rounded-full py-0.5 pl-2.5 pr-1 text-sm"
                  :class="{{ $isDx ? "n === 0 ? 'bg-brand-700 text-white' : " . $chip : $chip }}"
                  :title="otherNameOf('{{ $kind }}', id)">
                @if ($isDx)
                    <span x-show="n === 0" class="text-[0.7rem] font-semibold opacity-80">{{ __('Main') }}:</span>
                @endif
                <span class="truncate" x-text="nameOf('{{ $kind }}', id)"></span>
                @if ($isDx)
                    <button type="button" x-show="n > 0" @click.stop="makeMain(id)" class="rounded-full px-1 text-xs text-brand-700 hover:bg-brand-100" title="{{ __('Make main diagnosis') }}">★</button>
                @endif
                <button type="button" @click.stop="unchoose('{{ $kind }}', id)"
                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs opacity-70 hover:bg-black/10 hover:opacity-100"
                        :aria-label="'{{ __('Remove') }} ' + nameOf('{{ $kind }}', id)">✕</button>
            </span>
        </template>
        <input type="text" x-ref="{{ $kind }}Input" x-model="pick.{{ $kind }}.q"
               @input="pick.{{ $kind }}.open = true; pick.{{ $kind }}.active = 0" @focus="pick.{{ $kind }}.open = true"
               @keydown="onPickKey($event, '{{ $kind }}')" autocomplete="off"
               class="min-w-[8rem] flex-1 border-0 p-0.5 text-sm focus:ring-0"
               placeholder="{{ $placeholder }}">
    </div>

    <ul x-show="pick.{{ $kind }}.open && (results('{{ $kind }}').length || canQuickAdd('{{ $kind }}'))" x-cloak
        class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-md border border-gray-200 bg-white text-sm shadow-lg">
        <template x-for="(o, k) in results('{{ $kind }}')" :key="o.id">
            <li @mousedown.prevent="choose('{{ $kind }}', o.id)" @mouseenter="pick.{{ $kind }}.active = k"
                class="flex cursor-pointer items-baseline justify-between gap-3 px-3 py-2"
                :class="pick.{{ $kind }}.active === k ? 'bg-brand-50' : ''">
                <span><span class="font-medium" x-text="nameOf('{{ $kind }}', o.id)"></span>
                    <span class="text-gray-500" x-text="otherNameOf('{{ $kind }}', o.id)"></span></span>
                @if ($isDx)<span class="text-xs tabular-nums text-gray-400" x-text="o.icd10 || ''"></span>@endif
            </li>
        </template>
        <li x-show="canQuickAdd('{{ $kind }}')" @mousedown.prevent="quickAdd('{{ $kind }}')"
            class="cursor-pointer border-t border-gray-100 px-3 py-2 text-brand-700 hover:bg-brand-50">
            + {{ __('Add') }} “<span x-text="pick.{{ $kind }}.q.trim()"></span>” {{ $addTo }}
        </li>
    </ul>
</div>
