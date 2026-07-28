<div x-data="{ trailerOpen: false }">
    {{-- Page-wide backdrop: fixed behind all content and faded into the dark base, so the title's
         imagery fills the background instead of being boxed into the hero card.

         The wrapper covers the whole viewport in flat night, which deliberately masks the coloured
         edge gradients the body paints elsewhere. The artwork only occupies the top 80vh, so
         without this the body's colour resumed below it and the two met in a visible seam — on a
         title page the art should be the only thing in the background.

         Titles with no backdrop skip this entirely and keep the body's gradient, rather than
         sitting on a flat black page with nothing behind them. --}}
    @if ($detail->backdropUrl())
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 bg-night">
            {{-- Intrinsic size of TMDB's w1280 backdrop. --}}
            <img src="{{ $detail->backdropUrl() }}" alt="" width="1280" height="720"
                 class="h-[80vh] w-full object-cover object-top">
            <div class="absolute inset-x-0 top-0 h-[80vh] bg-linear-to-b from-night/50 via-night/80 to-night"></div>
        </div>
    @endif

    {{-- Breadcrumb --}}
    <a href="{{ url('/') }}" wire:navigate
       class="inline-flex items-center gap-1 text-sm font-medium text-slate-400 transition hover:text-white">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
        Home
    </a>

    {{-- Hero: poster, title and key facts, sitting directly over the page-wide backdrop --}}
    <section class="relative mt-6">
        <div class="relative flex flex-col gap-6 sm:flex-row sm:gap-8">
            {{-- Poster --}}
            <div class="w-40 shrink-0 self-center sm:w-56 sm:self-start lg:w-64">
                <div class="aspect-[2/3] overflow-hidden rounded-2xl bg-night-3 shadow-2xl shadow-black/60 ring-1 ring-white/10">
                    @if ($detail->posterUrl())
                        <img src="{{ $detail->posterUrl('w500') }}" alt="{{ $detail->title }} poster"
                             width="500" height="750"
                             class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-linear-to-br from-night-2 to-night-3">
                            <span class="text-5xl opacity-50">🍿</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Title + metadata --}}
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-3">
                    <p class="font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand">
                        {{ $detail->mediaType === \App\Enums\MediaType::Tv ? 'Series' : 'Movie' }}
                    </p>
                    @if ($detail->hasScore())
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-0.5 text-sm font-semibold text-slate-100"
                              title="TMDB user score">
                            <span class="text-brand">★</span>
                            {{ $detail->scoreLabel() }}
                            <span class="text-xs font-normal text-slate-400">/ 10</span>
                        </span>
                    @endif

                    {{-- Production status, but only when it says something — see showsStatus().
                         Anything still unreleased is highlighted; a series that is already out sits
                         quiet, since "Ended" is information but not news. --}}
                    @if ($detail->showsStatus())
                        {{-- Branches on isReleased(), not the raw status: TMDB marks upcoming films
                             "Released", so reading the status directly would give a title that is a
                             year away the same muted styling as one already out. --}}
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide',
                            'bg-brand/20 text-brand' => ! $detail->isReleased(),
                            'bg-white/10 text-slate-300' => $detail->isReleased(),
                        ])>
                            {{ $detail->statusLabel() }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-2 font-display text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl">
                    {{ $detail->title }}
                    @if ($detail->year)
                        <span class="font-sans text-2xl font-medium text-slate-400 sm:text-3xl">({{ $detail->year }})</span>
                    @endif
                </h1>

                {{-- How long it is. A movie answers "have I got time for this tonight?"; a series
                     answers "how much am I signing up for?" — which is why the counts are separate
                     facts rather than one string. --}}
                @if ($detail->lengthFacts()->isNotEmpty())
                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-400">
                        @foreach ($detail->lengthFacts() as $fact)
                            @if (! $loop->first)
                                <span aria-hidden="true" class="text-slate-600">·</span>
                            @endif
                            <span>{{ $fact }}</span>
                        @endforeach
                    </div>
                @endif

                {{-- Genre chips --}}
                @if ($detail->genres->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($detail->genres as $genre)
                            <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-slate-200">
                                {{ $genre }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Overview --}}
                @if ($detail->overview !== '')
                    <p class="mt-5 max-w-2xl text-slate-300">{{ $detail->overview }}</p>
                @else
                    <p class="mt-5 text-slate-400 italic">No description available.</p>
                @endif

                {{-- Directors / creators --}}
                @if ($detail->directors->isNotEmpty())
                    <p class="mt-5 text-sm text-slate-400">
                        <span class="font-semibold text-slate-200">{{ $detail->directorsLabel() }}:</span>
                        {{ $detail->directors->join(', ') }}
                    </p>
                @endif

                {{-- The language it was made in, not the language it's available in. --}}
                @if ($detail->languageName())
                    <p class="mt-2 text-sm text-slate-400">
                        <span class="font-semibold text-slate-200">Original language:</span>
                        {{ $detail->languageName() }}
                    </p>
                @endif

                {{-- Actions: trailer + wishlist --}}
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    @if ($detail->trailerEmbedUrl())
                        <button type="button" x-on:click="trailerOpen = true"
                                class="inline-flex items-center gap-2 rounded-full bg-linear-to-r from-brand to-brand-2 px-5 py-2.5 text-sm font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg>
                            Watch trailer
                        </button>
                    @endif

                    {{-- Wishlist toggle. Guests are bounced to login and returned here afterwards. --}}
                    <button type="button" wire:click="toggleWishlist" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition disabled:opacity-60
                                   {{ $this->inWishlist
                                       ? 'border border-pop/60 bg-pop/15 text-white hover:bg-pop/25'
                                       : 'border border-white/15 bg-white/5 text-slate-200 hover:border-pop/50 hover:text-white' }}">
                        <span>{{ $this->inWishlist ? '❤️' : '🤍' }}</span>
                        {{ $this->inWishlist ? 'Remove from wishlist' : 'Add to wishlist' }}
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Cast first: it is what people open a title page for, and cast photos are nearly always
         present where crew ones often aren't — leading with crew put a row of placeholder
         clapperboards at the top of the page and pushed the recognisable faces below the fold. --}}
    @if ($detail->cast->isNotEmpty())
        <x-member-carousel title="Cast" :members="$detail->cast" placeholder="🎭" key-prefix="cast" />
    @endif

    {{-- Crew (director, writers, producers…) --}}
    @if ($detail->crew->isNotEmpty())
        <x-member-carousel title="Crew" :members="$detail->crew" placeholder="🎬" key-prefix="crew" />
    @endif

    {{-- Somewhere to go next. Without this the page simply stopped, which on a site for finding
         something to watch is the worst place to leave someone. --}}
    @if ($detail->recommendations->isNotEmpty())
        <section class="mt-12" aria-labelledby="recommendations-heading">
            <h2 id="recommendations-heading" class="font-display text-2xl font-semibold sm:text-3xl">
                More like this
            </h2>

            <div class="mt-5">
                <x-media-carousel :items="$detail->recommendations->take(14)" key-prefix="rec" />
            </div>
        </section>
    @endif

    {{-- Trailer modal: opened by the hero "Watch trailer" button. The iframe is only mounted while
         open (x-if), so closing the modal stops playback instead of leaving audio running. --}}
    @if ($detail->trailerEmbedUrl())
        <div x-show="trailerOpen" x-cloak
             x-on:keydown.escape.window="trailerOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
            {{-- Dimmed backdrop; clicking it closes the modal. No backdrop-blur here: the filter
                 forces the trailer iframe onto its own GPU layer, which freezes the player's
                 auto-hiding controls in the visible state. --}}
            <div x-show="trailerOpen" x-transition.opacity x-on:click="trailerOpen = false"
                 class="absolute inset-0 bg-black/85"></div>

            {{-- Dialog proper. x-trap (Alpine's focus plugin, bundled with Livewire) moves focus
                 inside on open, keeps Tab within the dialog, and puts focus back on the button that
                 opened it when it closes. `.noscroll` locks the page behind so the backdrop doesn't
                 scroll under the video. Escape is handled separately, on the wrapper above. --}}
            <div x-show="trailerOpen"
                 x-trap.noscroll="trailerOpen"
                 role="dialog" aria-modal="true" aria-label="{{ $detail->title }} trailer"
                 x-transition:enter="transition duration-200 ease-out"
                 x-transition:enter-start="scale-95 opacity-0"
                 x-transition:enter-end="scale-100 opacity-100"
                 class="relative w-full max-w-4xl">
                <button type="button" x-on:click="trailerOpen = false" aria-label="Close trailer"
                        class="absolute -top-3 -right-3 z-10 flex h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-night text-white shadow-lg transition hover:bg-brand hover:text-night">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>

                <div class="aspect-video overflow-hidden rounded-2xl bg-black shadow-2xl shadow-black/60 ring-1 ring-white/10">
                    <template x-if="trailerOpen">
                        <iframe src="{{ $detail->trailerEmbedUrl() }}?autoplay=1" title="{{ $detail->title }} trailer"
                                class="h-full w-full"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </template>
                </div>
            </div>
        </div>
    @endif
</div>
