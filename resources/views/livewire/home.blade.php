<div>
    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-3xl border border-white/10 bg-night-2/60 px-6 py-12 sm:px-10 sm:py-16">
        {{-- Colourful ambient glows --}}
        <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-grape/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 h-72 w-72 rounded-full bg-brand/20 blur-3xl"></div>

        <div class="relative">
            <p class="font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand">Your next binge, sorted</p>
            <h1 class="mt-3 max-w-2xl font-display text-4xl font-bold leading-[1.05] sm:text-6xl">
                Great {{ $currentType === \App\Enums\MediaType::Tv ? 'series' : 'movies' }},
                <span class="text-gradient">by the genre</span> you're in the mood for.
            </h1>
            <p class="mt-4 max-w-xl text-slate-300">
                Explore hand-picked genres, dive into any title's details, and build a wishlist you'll actually get to.
            </p>

            {{-- Movies / Series toggle --}}
            <div class="mt-8 inline-flex rounded-full border border-white/10 bg-night/60 p-1 backdrop-blur">
                @foreach ($this->mediaTypes as $type)
                    <button type="button" wire:click="setMediaType('{{ $type['value'] }}')"
                            @class([
                                'rounded-full px-5 py-2 text-sm font-semibold transition',
                                'bg-linear-to-r from-brand to-brand-2 text-night shadow' => $currentType->value === $type['value'],
                                'text-slate-300 hover:text-white' => $currentType->value !== $type['value'],
                            ])>
                        {{ $type['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Genre rows --}}
    <div wire:loading.class="opacity-50" wire:target="setMediaType" class="transition">
        @forelse ($rows as $row)
            @continue ($row['page']->items->isEmpty())
            <section class="mt-12" wire:key="genre-{{ $currentType->value }}-{{ $row['genre']->id }}">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div class="flex items-baseline gap-3">
                        <h2 class="font-display text-2xl font-semibold sm:text-3xl">{{ $row['genre']->name }}</h2>
                        <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-slate-300">
                            {{ number_format($row['page']->totalResults) }} titles
                        </span>
                    </div>
                    <a href="{{ url("/genre/{$currentType->routeSegment()}/{$row['genre']->id}") }}" wire:navigate
                       class="shrink-0 text-sm font-semibold text-brand transition hover:text-pop">
                        See all →
                    </a>
                </div>

                {{-- Horizontal poster carousel with clickable arrows (a few titles from the genre) --}}
                <div x-data="carousel" class="relative">
                    {{-- Left arrow (hidden at the start of the row and on touch layouts) --}}
                    <button type="button" x-show="canScrollLeft" x-cloak @click="scroll(-1)" aria-label="Scroll left"
                            class="absolute -left-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
                    </button>

                    {{-- Scrollable track --}}
                    <div x-ref="track" @scroll.passive="update()"
                         class="no-scrollbar flex snap-x gap-4 overflow-x-auto scroll-smooth pb-1">
                        @foreach ($row['page']->items->take(14) as $item)
                            <div class="w-32 shrink-0 snap-start sm:w-40">
                                <x-media-card :item="$item" />
                            </div>
                        @endforeach
                    </div>

                    {{-- Right arrow (hidden at the end of the row and on touch layouts) --}}
                    <button type="button" x-show="canScrollRight" x-cloak @click="scroll(1)" aria-label="Scroll right"
                            class="absolute -right-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/10 bg-night/80 text-white shadow-lg backdrop-blur transition hover:bg-brand hover:text-night sm:flex">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            </section>
        @empty
            <p class="mt-12 text-center text-slate-400">No genres available right now.</p>
        @endforelse
    </div>
</div>
