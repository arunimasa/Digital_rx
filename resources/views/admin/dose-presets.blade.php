<x-app-layout :title="__('Dose presets')">
    <x-slot name="header"><x-page-header :title="__('Dose presets')" /></x-slot>
    @php($types = ['dose' => __('Dose'), 'timing' => __('Time'), 'duration' => __('Duration'), 'instruction' => __('Instruction')])
    <div class="max-w-5xl space-y-6">
        <p class="text-sm text-gray-600">{{ __('These choices appear in the medicine rows of the prescription screen. Doctors can still type anything else.') }}</p>

        <form method="POST" action="{{ route('admin.dose-presets.store') }}" class="panel p-4 flex flex-wrap items-end gap-3 text-sm">
            @csrf
            <div><label class="text-xs text-gray-500">{{ __('Type') }}</label>
                <select name="type" class="block text-sm">@foreach ($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="text-xs text-gray-500">বাংলা *</label><input name="label_bn" required class="block text-sm"></div>
            <div><label class="text-xs text-gray-500">English</label><input name="label_en" class="block text-sm"></div>
            <x-btn>+ {{ __('Add') }}</x-btn>
        </form>

        <div class="grid md:grid-cols-2 gap-4">
            @foreach ($types as $type => $label)
                <section class="panel">
                    <div class="panel-head"><h2 class="section-title">{{ $label }}</h2></div>
                    <div class="divide-y divide-gray-100">
                        @foreach ($presets[$type] ?? [] as $p)
                            <form method="POST" action="{{ route('admin.dose-presets.update', $p) }}" class="px-3 py-2 flex items-center gap-2 text-sm">
                                @csrf @method('PUT')
                                <input type="hidden" name="type" value="{{ $p->type }}">
                                <input name="sort_order" value="{{ $p->sort_order }}" class="w-12 text-xs" title="{{ __('Order') }}">
                                <input name="label_bn" value="{{ $p->label_bn }}" class="flex-1 min-w-0 text-sm">
                                <input name="label_en" value="{{ $p->label_en }}" class="flex-1 min-w-0 text-sm">
                                <input type="checkbox" name="is_active" value="1" @checked($p->is_active) title="{{ __('Active') }}">
                                <button class="text-xs link">{{ __('Save') }}</button>
                                <button form="del-{{ $p->id }}" class="text-red-600 text-xs">✕</button>
                            </form>
                            <form id="del-{{ $p->id }}" method="POST" action="{{ route('admin.dose-presets.destroy', $p) }}" class="hidden">@csrf @method('DELETE')</form>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
