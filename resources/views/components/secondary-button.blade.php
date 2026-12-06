<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-800 hover:border-brand-400 hover:bg-brand-50 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
