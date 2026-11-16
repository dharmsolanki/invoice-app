@if (session('success'))
    <div x-data="{ open: true }" x-show="open" role="status"
         class="mb-6 flex items-start gap-2 rounded border border-paid/30 bg-paid-soft px-4 py-3 text-sm font-medium text-paid print:hidden">
        <x-icon name="check" class="mt-0.5 h-4 w-4" />
        <span class="flex-1">{{ session('success') }}</span>
        <button type="button" @click="open = false" aria-label="Close message"
                class="-m-1 rounded p-1 hover:bg-paid/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-paid">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif