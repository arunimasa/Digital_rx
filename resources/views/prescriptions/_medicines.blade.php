{{-- Medicine rows with autocomplete. Needs the rxForm Alpine scope. --}}
<div class="space-y-2">
    <div class="hidden md:grid grid-cols-12 gap-2 px-1 text-xs font-semibold text-gray-500">
        <div class="col-span-3">{{ __('Medicine') }}</div>
        <div class="col-span-2">{{ __('Dose') }}</div>
        <div class="col-span-2">{{ __('Time') }}</div>
        <div class="col-span-2">{{ __('Instruction') }}</div>
        <div class="col-span-3">{{ __('Duration') }}</div>
    </div>

    <template x-for="(row, i) in rows" :key="row.key">
        <div class="grid grid-cols-12 gap-x-2 gap-y-1 items-start rounded-md p-1"
             :class="{ 'bg-red-50 ring-1 ring-red-300': rowWarning(row) === 'allergy', 'bg-amber-50 ring-1 ring-amber-300': rowWarning(row) === 'duplicate' }">
            <input type="hidden" :name="`medicines[${i}][medicine_id]`" :value="row.medicine_id ?? ''">
            <input type="hidden" :name="`medicines[${i}][brand_name]`" :value="row.medicine_id ? row.brand_name : row.query">
            <input type="hidden" :name="`medicines[${i}][label]`" :value="row.query">
            <input type="hidden" :name="`medicines[${i}][generic_name]`" :value="row.generic_name">
            <input type="hidden" :name="`medicines[${i}][company]`" :value="row.company">

            <div class="col-span-12 md:col-span-3 relative">
                <div class="flex items-center gap-1">
                    <span class="w-5 shrink-0 text-right text-xs tabular-nums text-gray-400" x-text="(i + 1) + '.'"></span>
                    <input type="text" x-model="row.query" @input="onMedInput(row)" @keydown="onMedKey($event, row, i)" @blur="closeLater(row)"
                           @focus="row.results.length && (row.open = true)" autocomplete="off"
                           class="pad-input" :class="row.medicine_id ? 'font-semibold' : ''"
                           placeholder="{{ __('Type brand or generic…') }}">
                </div>
                <div class="ms-6 text-xs text-gray-500 truncate" x-show="row.generic_name" x-text="row.generic_name + (row.company ? ' · ' + row.company : '')"></div>
                <div class="ms-6 text-xs font-medium text-red-700" x-show="notPicked(row)" x-cloak>{{ __('Pick it from the list') }}</div>

                <ul x-show="row.open && row.results.length" x-cloak
                    class="absolute z-30 ms-6 mt-1 w-[calc(100%-1.5rem)] max-h-72 overflow-auto bg-white border border-gray-200 rounded-md shadow-lg text-sm">
                    <template x-for="(item, k) in row.results" :key="item.medicine_id">
                        <li @mousedown.prevent="pickMed(row, item, i)" @mouseenter="row.active = k"
                            class="px-3 py-2 cursor-pointer" :class="row.active === k ? 'bg-brand-50' : ''">
                            <div class="font-medium" x-text="item.label"></div>
                            <div class="text-xs text-gray-500" x-text="(item.generic_name || '') + (item.company ? ' · ' + item.company : '')"></div>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="col-span-6 md:col-span-2">
                <input type="text" :id="`dose-${row.key}`" :name="`medicines[${i}][dose]`" x-model="row.dose" :list="`dl-dose-${lang}`"
                       class="pad-input" placeholder="{{ __('Dose') }}">
            </div>
            <div class="col-span-6 md:col-span-2">
                <input type="text" :name="`medicines[${i}][timing]`" x-model="row.timing" :list="`dl-timing-${lang}`"
                       class="pad-input" placeholder="{{ __('Time') }}">
            </div>
            <div class="col-span-6 md:col-span-2">
                <input type="text" :name="`medicines[${i}][instruction]`" x-model="row.instruction" :list="`dl-instruction-${lang}`"
                       class="pad-input" placeholder="{{ __('Instruction') }}">
            </div>
            <div class="col-span-6 md:col-span-3 flex gap-1">
                <input type="text" :name="`medicines[${i}][duration]`" x-model="row.duration" :list="`dl-duration-${lang}`"
                       class="pad-input" placeholder="{{ __('Duration') }}">
                <div class="flex flex-col text-gray-400 leading-none">
                    <button type="button" @click="moveRow(i, -1)" class="hover:text-gray-700 text-xs" title="{{ __('Move up') }}">▲</button>
                    <button type="button" @click="moveRow(i, 1)" class="hover:text-gray-700 text-xs" title="{{ __('Move down') }}">▼</button>
                </div>
                <button type="button" @click="removeRow(i)" class="text-gray-400 hover:text-red-600 px-1" title="{{ __('Remove') }}">✕</button>
            </div>
            <div class="col-span-12 md:col-start-1 md:col-span-11 ms-6" x-show="row.medicine_id || row.remarks" x-cloak>
                <input type="text" :name="`medicines[${i}][remarks]`" x-model="row.remarks" maxlength="255"
                       class="pad-input !border-dashed text-gray-700" placeholder="{{ __('Remarks (optional), e.g. stop if rash appears') }}">
            </div>
        </div>
    </template>

    <button type="button" @click="addRow()" class="text-sm link">+ {{ __('Add medicine row') }}</button>
</div>
