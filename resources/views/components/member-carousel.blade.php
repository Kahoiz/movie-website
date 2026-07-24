@props([
    'title',
    'members',
    'placeholder' => '🎭',
    'keyPrefix' => 'member',
])

{{-- A titled, horizontally-scrollable row of people (cast or crew) with arrow controls, mirroring
     the frontpage genre carousels. Arrows hide themselves at each end and on touch layouts. --}}
<section class="mt-12">
    <h2 class="font-display text-2xl font-semibold sm:text-3xl">{{ $title }}</h2>

    <div x-data="carousel" class="relative mt-5">
        {{-- Left arrow (hidden at the start of the row and on touch layouts) --}}
        <button type="button" x-show="canScrollLeft" x-cloak x-on:click="scroll(-1)" aria-label="Scroll left"
                class="absolute -left-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
        </button>

        {{-- Scrollable track --}}
        <div x-ref="track" x-on:scroll.passive="update()"
             class="no-scrollbar flex snap-x gap-4 overflow-x-auto scroll-smooth pb-1">
            @foreach ($members as $member)
                <div class="w-28 shrink-0 snap-start sm:w-32" wire:key="{{ $keyPrefix }}-{{ $loop->index }}">
                    <x-person-card :person="$member" :placeholder="$placeholder" />
                </div>
            @endforeach
        </div>

        {{-- Right arrow (hidden at the end of the row and on touch layouts) --}}
        <button type="button" x-show="canScrollRight" x-cloak x-on:click="scroll(1)" aria-label="Scroll right"
                class="absolute -right-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" /></svg>
        </button>
    </div>
</section>
