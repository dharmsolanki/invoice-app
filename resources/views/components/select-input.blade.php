<select {{ $attributes->merge(['class' => 'block w-full rounded border-rule bg-white text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary']) }}>
    {{ $slot }}
</select>