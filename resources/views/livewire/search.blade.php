<!--
THESIS: A catalogue you narrow rather than one you query. Refuses the category's search box plus
separate "advanced filters" panel: actors and genres are typed into the same bar as everything
else and land as chips, and there is no free-text title field at all, because looking up a title
you can already name is a job this surface deliberately doesn't take.
OWN-WORLD: The site's night-blue ground and corner glow, Fredoka headings, pill controls. New here:
filters are chips whose hue names their kind — grape a genre, blue a person, plain glass a value —
so a six-chip query is readable at a glance, and a left rail of the same pills for the things that
never come in bulk.
STORY: "I don't know what it's called, but I know what I want." Type an actor or genre, stack them,
watch the count move; leave with a title open.
FIRST VIEWPORT: At rest, a drifting wall of real posters from the catalogue behind a heading and one
oversized console bar, and nothing else — the wall says "catalogue" before a word is read. Once a
search runs the wall goes (posters become the content), chips appear inside the bar, and below sit
the result count and sort beside an 18rem filter rail with the grid filling the rest. Primary action
is the bar; it holds focus.
FORM: Command bar plus persistent filter rail — the composition the user picked directly across two
decisions, so no seed roll was dealt and no staging challengers apply.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, and DESIGN.md
-->
@php
    // Every action and bound property that changes the *results*. Listed explicitly because the one
    // thing that must not dim the grid is typing in the bar: suggestions fire a request per
    // keystroke, and a result set that flickers under every letter is unreadable.
    $resultTargets = 'toggleGenre,addPerson,removePerson,setType,resetAll,'
        .'clearYears,clearRating,clearRuntime,clearLanguage,previousPage,nextPage,'
        .'sort,minRating,fromYear,toYear,runtime,language,matchAllGenres';

    $query = $this->query();
    $resting = $query->isEmpty();
@endphp

<div x-data="searchSurface" class="relative pb-4"
     x-on:paged.window="window.scrollTo({ top: 0, behavior: 'smooth' })">

    {{-- The one state with no posters of its own to show. Everywhere else the grid is full, and
         artwork behind a dense poster grid turns the page to mud. --}}
    @if ($result->page->items->isEmpty())
        <x-poster-wall :posters="$this->backdropPosters()" />
    @endif

    {{-- The page's name, for assistive tech and search engines only. On screen the bar says what
         this is faster than a heading could, and a hero would push the controls below the fold. --}}
    <h1 class="sr-only">Search movies and series</h1>

    {{-- ─────────────────────────── The command bar ─────────────────────────── --}}
    <div>
        <div x-on:click.outside="close()" x-on:keydown.escape.window="close()"
             class="relative z-30 rounded-3xl border border-white/10 bg-night-2/70 shadow-xl shadow-black/30 backdrop-blur-md transition focus-within:border-brand/40 focus-within:shadow-brand/5">

            {{-- Input row --}}
            <div class="flex flex-wrap items-center gap-2 px-4 py-3 sm:flex-nowrap sm:gap-3 sm:px-5">
                <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                </svg>

                <label for="search-input" class="sr-only">Add an actor or a genre to your search</label>
                <input id="search-input" type="search" autocomplete="off"
                       role="combobox" aria-autocomplete="list" aria-controls="search-suggestions"
                       x-bind:aria-expanded="isOpen ? 'true' : 'false'"
                       wire:model.live.debounce.350ms="draft"
                       x-ref="input"
                       x-on:focus="open()"
                       x-on:input="open(); activeIndex = -1"
                       x-on:keydown.down.prevent="move(1)"
                       x-on:keydown.up.prevent="move(-1)"
                       x-on:keydown.enter.prevent="choose()"
                       placeholder="Add an actor or a genre…"
                       class="min-w-0 flex-1 bg-transparent py-1 text-base text-white placeholder:text-slate-400 focus:outline-none sm:text-lg">

                {{-- Suggestions are in flight. Sits in the bar rather than over the results, because
                     it belongs to what is being typed. --}}
                <svg wire:loading wire:target="draft" class="h-4 w-4 shrink-0 animate-spin text-brand" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>

                {{-- Movies / Series. Sits in the bar because it changes what every other control in
                     the page means — which genres exist, whether length applies at all. --}}
                <div class="flex shrink-0 rounded-full border border-white/10 bg-night/60 p-0.5 max-sm:order-last max-sm:w-full">
                    @foreach ([['movie', 'Movies', '🎬'], ['series', 'Series', '📺']] as [$segment, $label, $icon])
                        <button type="button" wire:click="setType('{{ $segment }}')"
                                @class([
                                    'rounded-full px-2.5 py-1.5 text-sm font-semibold transition max-sm:flex-1 sm:px-4',
                                    'bg-linear-to-r from-brand to-brand-2 text-night shadow' => $currentType->routeSegment() === $segment,
                                    'text-slate-300 hover:text-white' => $currentType->routeSegment() !== $segment,
                                ])>
                            <span aria-hidden="true">{{ $icon }}</span>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Applied filters. Inside the bar, so the query reads as one object rather than as a
                 box plus a list of things that happened to it. --}}
            @if (! $resting)
                <div class="flex flex-wrap items-center gap-2 border-t border-white/10 px-4 py-3 sm:px-5">
                    @foreach ($this->selectedGenres() as $genre)
                        <x-search-chip tone="genre" :label="$genre->name" remove="toggleGenre({{ $genre->id }})"
                                       wire:key="chip-genre-{{ $genre->id }}" />
                    @endforeach

                    @foreach ($this->selectedPeople() as $person)
                        <x-search-chip tone="person" :label="$person->name" :image="$person->profileUrl('w185')"
                                       remove="removePerson({{ $person->id }})"
                                       wire:key="chip-person-{{ $person->id }}" />
                    @endforeach

                    @if ($query->fromYear !== null || $query->toYear !== null)
                        <x-search-chip
                            :label="$query->fromYear === $query->toYear && $query->fromYear !== null
                                ? $query->fromYear
                                : ($query->fromYear ?? 'Earliest').'–'.($query->toYear ?? 'Now')"
                            remove="clearYears" />
                    @endif

                    @if ($query->minRating !== null)
                        <x-search-chip label="★ {{ number_format($query->minRating, 1) }}+" remove="clearRating" />
                    @endif

                    @if ($query->runtime !== null)
                        <x-search-chip :label="\App\Support\SearchQuery::RUNTIMES[$query->runtime]['label']" remove="clearRuntime" />
                    @endif

                    @if ($query->language !== null)
                        <x-search-chip :label="\App\Support\SearchQuery::LANGUAGES[$query->language]" remove="clearLanguage" />
                    @endif

                    {{-- Two or more genres are ambiguous on their own, so the choice appears exactly
                         when it starts to mean something. --}}
                    @if (count($query->genreIds) > 1)
                        {{-- Deliberately NOT grape, even though it is about genres: this sits in the
                             same row as the genre chips, and grape is what teaches "this is a genre
                             filter you can remove". A setting that can't be dismissed must not wear
                             the dismissable colour. Brand is what the rest of the site already uses
                             for the current state of a control — the media-type switch, the active
                             nav tab — which is exactly what this is. --}}
                        <div role="group" aria-label="How your genres combine"
                             class="inline-flex items-center gap-1 rounded-full bg-night/50 p-1 text-xs ring-1 ring-white/10">
                            @foreach ([[false, 'Any genre'], [true, 'All genres']] as [$value, $label])
                                <button type="button" wire:click="$set('matchAllGenres', {{ $value ? 'true' : 'false' }})"
                                        aria-pressed="{{ $query->matchAllGenres === $value ? 'true' : 'false' }}"
                                        @class([
                                            'rounded-full px-2.5 py-1 font-semibold transition',
                                            'bg-brand/20 text-brand ring-1 ring-brand/40' => $query->matchAllGenres === $value,
                                            'text-slate-400 hover:text-white' => $query->matchAllGenres !== $value,
                                        ])>{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif

                    <button type="button" wire:click="resetAll"
                            class="ml-auto shrink-0 text-sm font-medium text-slate-400 underline decoration-dotted underline-offset-4 transition hover:text-white">
                        Clear all
                    </button>
                </div>
            @endif

            {{-- ── Suggestions ── --}}
            @php
                $suggestions = $this->suggestions();
                $hasSuggestions = $suggestions['people']->isNotEmpty()
                    || $suggestions['genres']->isNotEmpty();
                $draft = trim($this->draft);
            @endphp

            @if ($draft !== '')
                <div x-show="isOpen" x-cloak x-ref="list" id="search-suggestions" role="listbox"
                     aria-label="Search suggestions"
                     class="absolute inset-x-0 top-full z-40 mt-2 max-h-[26rem] overflow-y-auto overscroll-contain rounded-2xl border border-white/10 bg-night-2/95 p-2 shadow-2xl shadow-black/60 backdrop-blur-xl">

                    @if ($suggestions['people']->isNotEmpty())
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Actors &amp; crew</p>
                        @foreach ($suggestions['people'] as $person)
                            <button type="button" wire:click="addPerson({{ $person->id }})" data-option role="option" aria-selected="false"
                                    id="opt-person-{{ $person->id }}" wire:key="sugg-person-{{ $person->id }}"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition hover:bg-white/10 data-active:bg-white/10">
                                @if ($person->profileUrl())
                                    <img src="{{ $person->profileUrl('w185') }}" alt="" width="72" height="72" loading="lazy"
                                         class="h-9 w-9 shrink-0 rounded-full object-cover ring-1 ring-white/10">
                                @else
                                    {{-- Drawn rather than an emoji: TMDB has no photo for a lot of
                                         working actors, so this appears often, and it has to render
                                         identically everywhere the poster fallbacks do. --}}
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky/20 text-blue-100">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-white">{{ $person->name }}</span>
                                    @if ($person->knownForLabel() !== '')
                                        <span class="block truncate text-xs text-slate-400">{{ $person->knownForLabel() }}</span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    @endif

                    @if ($suggestions['genres']->isNotEmpty())
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Genres</p>
                        @foreach ($suggestions['genres'] as $genre)
                            <button type="button" wire:click="toggleGenre({{ $genre->id }})" data-option role="option" aria-selected="false"
                                    id="opt-genre-{{ $genre->id }}" wire:key="sugg-genre-{{ $genre->id }}"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition hover:bg-white/10 data-active:bg-white/10">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-grape/25 text-violet-200">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a2 2 0 011.41.59l7 7a2 2 0 010 2.82l-5.58 5.58a2 2 0 01-2.82 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                </span>
                                <span class="block truncate text-sm font-semibold text-white">{{ $genre->name }}</span>
                            </button>
                        @endforeach
                    @endif

                    @unless ($hasSuggestions)
                        <p wire:loading.remove wire:target="draft" class="px-3 py-3 text-sm text-slate-400">
                            No actor or genre matches “{{ $draft }}”. Try a surname, or pick a genre from the list on the left.
                        </p>
                    @endunless
                </div>
            @endif
        </div>
    </div>

    {{-- ─────────────────────────── Results ─────────────────────────── --}}
    {{-- Rendered whether or not anything is narrowed. With no filters the query is simply "what's
         popular", so the surface opens as the thing it is — a catalogue with its controls already
         to hand — instead of as a splash screen that has to be dismissed before it does anything. --}}
    <div class="mt-6 lg:grid lg:grid-cols-[18rem_1fr] lg:gap-8">

            {{-- ── Filter rail ── --}}
            <div class="mb-4 lg:hidden">
                <button type="button" x-on:click="filtersOpen = !filtersOpen"
                        class="flex w-full items-center justify-between rounded-2xl border border-white/10 bg-night-2/60 px-4 py-3 text-sm font-semibold text-white">
                    <span class="flex items-center gap-2">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M10 18h4" />
                        </svg>
                        Refine
                    </span>
                    <svg class="h-4 w-4 text-slate-400 transition" x-bind:class="filtersOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            <aside x-bind:class="filtersOpen ? 'block' : 'hidden'"
                   class="mb-8 space-y-8 lg:sticky lg:top-24 lg:mb-0 lg:block lg:max-h-[calc(100vh-8rem)] lg:self-start lg:overflow-y-auto lg:pr-2">

                {{-- Genres --}}
                <section>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Genres</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($this->genreOptions() as $genre)
                            @php $on = in_array($genre->id, $query->genreIds, true); @endphp
                            <button type="button" wire:click="toggleGenre({{ $genre->id }})" wire:key="rail-genre-{{ $genre->id }}"
                                    aria-pressed="{{ $on ? 'true' : 'false' }}"
                                    @class([
                                        'rounded-full px-3 py-1.5 text-sm font-medium ring-1 transition',
                                        'bg-grape/30 text-violet-100 ring-grape/60' => $on,
                                        'bg-white/5 text-slate-300 ring-white/10 hover:bg-white/10 hover:text-white' => ! $on,
                                    ])>
                                {{ $genre->name }}
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- Release years --}}
                <section>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Release year</h2>
                    <div class="mt-3 flex items-center gap-2">
                        <label class="sr-only" for="year-from">Earliest year</label>
                        <select id="year-from" wire:model.live="fromYear"
                                class="w-full rounded-xl border border-white/10 bg-night-2 px-3 py-2 text-sm text-slate-200 transition focus:border-brand/50 focus:outline-none">
                            <option value="">Earliest</option>
                            @foreach ($this->yearOptions() as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                        <span class="shrink-0 text-slate-500">–</span>
                        <label class="sr-only" for="year-to">Latest year</label>
                        <select id="year-to" wire:model.live="toYear"
                                class="w-full rounded-xl border border-white/10 bg-night-2 px-3 py-2 text-sm text-slate-200 transition focus:border-brand/50 focus:outline-none">
                            <option value="">Now</option>
                            @foreach ($this->yearOptions() as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                </section>

                {{-- Rating --}}
                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Minimum rating</h2>
                        <span class="text-sm font-semibold {{ $query->minRating === null ? 'text-slate-500' : 'text-brand' }}">
                            {{ $query->minRating === null ? 'Any' : '★ '.number_format($query->minRating, 1) }}
                        </span>
                    </div>
                    <label class="sr-only" for="rating">Minimum rating</label>
                    {{-- Debounced: a range fires an event per pixel dragged, and each one is a
                         TMDB round-trip. Long enough to land on a value, short enough to feel live. --}}
                    {{-- max is 10, TMDB's own ceiling and the same one SearchQuery accepts: a
                         control that can't reach a value the state can hold silently rewrites it
                         the moment it's touched. --}}
                    <input id="rating" type="range" min="0" max="10" step="0.5"
                           wire:model.live.debounce.400ms="minRating"
                           class="mt-3 w-full accent-brand">
                    @if ($query->minRating !== null)
                        <p class="mt-2 text-xs text-slate-500">Only titles with at least 100 ratings count.</p>
                    @endif
                </section>

                {{-- Length. Movies only: TMDB records no runtime for series. --}}
                <section>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Length</h2>
                    @if ($currentType === \App\Enums\MediaType::Tv)
                        <p class="mt-3 text-sm text-slate-500">TMDB only records a runtime for movies.</p>
                    @else
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach (['' => 'Any'] + array_map(fn ($bucket) => $bucket['label'], \App\Support\SearchQuery::RUNTIMES) as $key => $label)
                                <button type="button" wire:click="$set('runtime', '{{ $key }}')" wire:key="runtime-{{ $key ?: 'any' }}"
                                        @class([
                                            'rounded-full px-3 py-1.5 text-sm font-medium ring-1 transition',
                                            'bg-white/15 text-white ring-white/25' => ($query->runtime ?? '') === $key,
                                            'bg-white/5 text-slate-300 ring-white/10 hover:bg-white/10 hover:text-white' => ($query->runtime ?? '') !== $key,
                                        ])>
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Original language --}}
                <section>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Original language</h2>
                    <label class="sr-only" for="language">Original language</label>
                    <select id="language" wire:model.live="language"
                            class="mt-3 w-full rounded-xl border border-white/10 bg-night-2 px-3 py-2 text-sm text-slate-200 transition focus:border-brand/50 focus:outline-none">
                        <option value="">Any language</option>
                        @foreach (\App\Support\SearchQuery::LANGUAGES as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </section>
            </aside>

            {{-- ── Result column ── --}}
            <div wire:loading.class="opacity-40" wire:target="{{ $resultTargets }}" class="transition duration-200">

                {{-- Count and sort --}}
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-white/10 pb-4">
                    @php
                        // Built as one string rather than as interleaved tags, so the sentence a
                        // visitor reads is the sentence in the source — line breaks in markup are
                        // whitespace on screen but not in the markup itself.
                        $found = $result->page->totalResults;
                        $noun = $currentType === \App\Enums\MediaType::Tv
                            ? 'series'
                            : \Illuminate\Support\Str::plural('movie', $found);
                        $summary = sprintf(
                            '%s %s your %d %s',
                            $noun,
                            $found === 1 ? 'matches' : 'match',
                            $query->activeCount(),
                            \Illuminate\Support\Str::plural('filter', $query->activeCount()),
                        );
                    @endphp
                    @if ($resting)
                        {{-- No filters yet, so a match count would be the size of the whole
                             catalogue — a number that tells nobody anything. --}}
                        {{-- Two lines at every width: inlined, the second half runs on after the
                             heading, and wrapped it would start on a dangling dash. --}}
                        <p class="text-sm text-slate-400">
                            <span class="block font-display text-xl font-bold text-white">Popular right now</span>
                            <span class="block">Narrow it with the bar or the filters.</span>
                        </p>
                    @else
                        <p class="text-sm text-slate-400">
                            <span class="font-display text-xl font-bold text-white">{{ number_format($found) }}</span>
                            {{ $summary }}
                        </p>
                    @endif

                    <div class="flex items-center gap-2">
                        <label for="sort" class="text-sm text-slate-500">Sort</label>
                        <select id="sort" wire:model.live="sort"
                                class="rounded-xl border border-white/10 bg-night-2 px-3 py-2 text-sm font-medium text-slate-200 transition focus:border-brand/50 focus:outline-none">
                            @foreach (\App\Support\SearchQuery::SORTS as $key => $option)
                                <option value="{{ $key }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- What couldn't be applied, and what to do about it. --}}
                @foreach ($result->notices as $notice)
                    <p wire:key="notice-{{ $loop->index }}"
                       class="mt-4 flex items-start gap-2.5 rounded-xl border border-brand/25 bg-brand/10 px-4 py-3 text-sm text-amber-100">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ $notice }}
                    </p>
                @endforeach

                @if ($result->page->items->isNotEmpty())
                    {{-- Columns are divisors of 20 (a full TMDB page) so every row fills completely.
                         The signature in the key restarts the entrance whenever the query changes,
                         which is the one authored moment on this page: results arriving. --}}
                    <div class="results-in mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4 xl:grid-cols-5"
                         wire:key="grid-{{ md5($query->activeCount().implode(',', $query->genreIds).implode(',', $query->castIds).$query->sort.$this->page) }}">
                        @foreach ($result->page->items as $item)
                            <x-media-card :item="$item" :subtitle="$item->metaLabel()"
                                          style="--i: {{ $loop->index }}"
                                          wire:key="result-{{ $currentType->value }}-{{ $item->id }}" />
                        @endforeach
                    </div>

                    @if ($this->totalPages > 1)
                        <x-pagination-nav :page="$this->page" :total-pages="$this->totalPages" class="mt-10" />
                    @endif
                @else
                    {{-- Nothing matched. Name it, then hand over the loosest thing to let go of —
                         a search that ends here should still offer a next move. --}}
                    <div class="mt-10 rounded-2xl border border-white/10 bg-night-2/40 px-6 py-12 text-center">
                        <p class="text-4xl" aria-hidden="true">🍿</p>
                        <h2 class="mt-4 font-display text-xl font-semibold text-white">
                            {{ sprintf('Nothing matches all %d %s', $query->activeCount(), \Illuminate\Support\Str::plural('filter', $query->activeCount())) }}
                        </h2>
                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-400">
                            Every filter narrows the last one. Letting go of one of these usually opens it back up.
                        </p>

                        <div class="mt-6 flex flex-wrap justify-center gap-2">
                            @if ($query->matchAllGenres && count($query->genreIds) > 1)
                                <button type="button" wire:click="$set('matchAllGenres', false)"
                                        class="rounded-full bg-grape/25 px-4 py-2 text-sm font-semibold text-violet-100 ring-1 ring-grape/50 transition hover:bg-grape/35">
                                    Match any genre instead
                                </button>
                            @endif
                            @if ($query->minRating !== null)
                                <button type="button" wire:click="clearRating"
                                        class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-slate-200 ring-1 ring-white/15 transition hover:bg-white/15">
                                    Drop the ★ {{ number_format($query->minRating, 1) }}+ rating
                                </button>
                            @endif
                            @if ($query->fromYear !== null || $query->toYear !== null)
                                <button type="button" wire:click="clearYears"
                                        class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-slate-200 ring-1 ring-white/15 transition hover:bg-white/15">
                                    Drop the year range
                                </button>
                            @endif
                            @if ($query->language !== null)
                                <button type="button" wire:click="clearLanguage"
                                        class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-slate-200 ring-1 ring-white/15 transition hover:bg-white/15">
                                    Drop {{ \App\Support\SearchQuery::LANGUAGES[$query->language] }}
                                </button>
                            @endif
                            @if ($query->runtime !== null)
                                <button type="button" wire:click="clearRuntime"
                                        class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-slate-200 ring-1 ring-white/15 transition hover:bg-white/15">
                                    Drop “{{ \App\Support\SearchQuery::RUNTIMES[$query->runtime]['label'] }}”
                                </button>
                            @endif
                            <button type="button" wire:click="resetAll"
                                    class="rounded-full border border-white/15 px-4 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">
                                Start over
                            </button>
                        </div>
                    </div>
                @endif
            </div>
    </div>
</div>
