<div x-data
     wire:init="prefetchAround"
     x-on:paged.window="window.scrollTo({ top: 0, behavior: 'smooth' }); $wire.prefetchAround()"
     x-on:keydown.window.arrow-left="$wire.page > 1 && $wire.previousPage()"
     x-on:keydown.window.arrow-right="$wire.page < $wire.totalPages && $wire.nextPage()">
    {{-- Breadcrumb --}}
    <a href="{{ url('/') }}" wire:navigate
       class="inline-flex items-center gap-1 text-sm font-medium text-slate-400 transition hover:text-white">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
        Home
    </a>

    {{-- Header: media type, genre title, total count --}}
    <header class="mt-4 border-b border-white/10 pb-6">
        <p class="font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand">
            {{ $currentType === \App\Enums\MediaType::Tv ? 'Series' : 'Movies' }}
        </p>
        <div class="mt-2 flex flex-wrap items-baseline gap-x-4 gap-y-1">
            <h1 class="font-display text-4xl font-bold sm:text-5xl">{{ $genre->name }}</h1>
            <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-slate-300">
                {{ number_format($result->totalResults) }} titles
            </span>
        </div>
    </header>

    {{-- Grid of every title on this page --}}
    @if ($result->items->isNotEmpty())
        {{-- Top pagination (mirrors the bottom controls) --}}
        @if ($totalPages > 1)
            <x-pagination-nav :page="$page" :total-pages="$totalPages" class="mt-6" />
        @endif

        {{-- Columns are divisors of 20 (TMDB's page size) so every row fills completely --}}
        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-5">
            @foreach ($result->items as $item)
                <x-media-card :item="$item" wire:key="item-{{ $item->id }}" />
            @endforeach
        </div>

        {{-- Bottom pagination --}}
        @if ($totalPages > 1)
            <x-pagination-nav :page="$page" :total-pages="$totalPages" class="mt-10" />
        @endif

        {{-- Hint for the keyboard shortcut --}}
        @if ($totalPages > 1)
            <p class="mt-4 text-center text-xs text-slate-500">
                Tip: use the <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-sans">←</kbd>
                and <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-sans">→</kbd> arrow keys to change page.
            </p>
        @endif
    @else
        <p class="mt-12 text-center text-slate-400">No titles found for this genre.</p>
    @endif
</div>
