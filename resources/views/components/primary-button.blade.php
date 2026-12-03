<button {{ $attributes->merge(['type' => 'submit', 'class' => 'glass-btn glass-btn-primary inline-flex items-center px-4 py-2 text-xs font-semibold uppercase tracking-widest']) }}>
    {{ $slot }}
</button>
