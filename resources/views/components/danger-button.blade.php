<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded bg-overdue px-4 py-2 text-sm font-semibold text-white transition hover:brightness-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-overdue focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>