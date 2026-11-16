@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full rounded border-rule bg-white text-sm text-ink shadow-none placeholder:text-ink/40 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-paper disabled:text-ink/50']) }}>