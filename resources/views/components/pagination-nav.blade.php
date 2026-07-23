@props(['page', 'totalPages'])

{{-- Prev / Next pagination. wire:click targets the enclosing Livewire component. --}}
<nav {{ $attributes->merge(['class' => 'flex items-center justify-center gap-4']) }}>
    <button type="button" wire:click="previousPage" @disabled($page <= 1)
            class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-night-2 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-40">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
        Prev
    </button>

    <span class="text-sm font-medium text-slate-400">
        Page {{ number_format($page) }} of {{ number_format($totalPages) }}
    </span>

    <button type="button" wire:click="nextPage" @disabled($page >= $totalPages)
            class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-night-2 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-40">
        Next
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
    </button>
</nav>
