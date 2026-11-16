<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-rule bg-white']) }}>
    <table class="min-w-full text-left text-sm [&_td]:px-4 [&_td]:py-3 [&_th]:px-4 [&_th]:py-3">
        @isset($head)
            <thead class="border-b border-rule bg-paper text-xs font-semibold uppercase tracking-wide text-ink/60">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-rule">
            {{ $slot }}
        </tbody>
    </table>
</div>