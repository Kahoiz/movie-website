@props([
    'items',
    'keyPrefix' => 'item',
    'width' => 'w-32 sm:w-40',
])

{{-- A horizontally-scrollable row of poster cards with arrow controls, mirroring the cast and crew
     rows so a title page scrolls the same way all the way down.

     Only the carousel — no heading — because callers frame it differently: the frontpage pairs its
     heading with a "See all" link, a title page just names the section. Arrows hide themselves at
     each end and on touch layouts, where the row is swiped instead. --}}
<div x-data="carousel" class="relative">
    {{-- Left arrow (hidden at the start of the row and on touch layouts) --}}
    <button type="button" x-show="canScrollLeft" x-cloak x-on:click="scroll(-1)" aria-label="Scroll left"
            class="absolute -left-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
    </button>

    {{-- Scrollable track --}}
    <div x-ref="track" x-on:scroll.passive="update()"
         class="no-scrollbar flex snap-x gap-4 overflow-x-auto scroll-smooth pb-1">
        @foreach ($items as $item)
            <div class="{{ $width }} shrink-0 snap-start"
                 wire:key="{{ $keyPrefix }}-{{ $item->mediaType->value }}-{{ $item->id }}">
                <x-media-card :item="$item" />
            </div>
        @endforeach
    </div>

    {{-- Right arrow (hidden at the end of the row and on touch layouts) --}}
    <button type="button" x-show="canScrollRight" x-cloak x-on:click="scroll(1)" aria-label="Scroll right"
            class="absolute -right-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" /></svg>
    </button>
</div>
