<div>
    {{-- Backdrop borrowed from their best-known credit — TMDB's person endpoint has no backdrop of
         its own. The wrapper covers the viewport in flat night so the body's coloured edge
         gradients don't meet the artwork in a seam, matching the title pages. --}}
    @if ($person->backdropUrl())
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 bg-night">
            <img src="{{ $person->backdropUrl() }}" alt=""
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

    {{-- Profile: headshot alongside name and key facts --}}
    <section class="mt-6 flex flex-col gap-6 sm:flex-row sm:gap-8">
        <div class="w-40 shrink-0 self-center sm:w-56 sm:self-start">
            <div class="aspect-[2/3] overflow-hidden rounded-2xl bg-night-3 shadow-2xl shadow-black/60 ring-1 ring-white/10">
                @if ($person->profileUrl())
                    <img src="{{ $person->profileUrl() }}" alt="{{ $person->name }}"
                         class="h-full w-full object-cover">
                @else
                    <div class="flex h-full w-full items-center justify-center bg-linear-to-br from-night-2 to-night-3">
                        <span class="text-5xl opacity-50">🎭</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="min-w-0 flex-1">
            @if ($person->knownForDepartment)
                <p class="font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand">
                    {{ $person->knownForDepartment }}
                </p>
            @endif

            <h1 class="mt-2 font-display text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl">
                {{ $person->name }}
            </h1>

            {{-- Facts rather than prose: a biography is several paragraphs of text nobody reads on
                 the way to the filmography. Each item is omitted when TMDB has nothing for it, so
                 obscure people get a short line instead of a row of blanks.

                 "Born in" rather than a nationality: TMDB has no nationality field, and this is the
                 country off the end of place_of_birth, which is not always the same thing. --}}
            @php
                $facts = collect([
                    $person->age() === null
                        ? null
                        : $person->age().($person->isDeceased() ? ' years old at time of death' : ' years old'),
                    $person->birthCountry() ? 'Born in '.$person->birthCountry() : null,
                    $person->activeYears() ? 'Active '.$person->activeYears() : null,
                ])->filter();
            @endphp

            @if ($facts->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-400">
                    @foreach ($facts as $fact)
                        @if (! $loop->first)
                            <span class="text-slate-600">·</span>
                        @endif
                        <span>{{ $fact }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Filmography, split by how they were involved. Cameos sit last: one-episode guest spots and
         appearances as themselves would otherwise outrank real roles, since TMDB's popularity
         measures the title's fame rather than the size of the part. --}}
    <x-credit-grid title="Acting" :credits="$person->acting" key-prefix="acting" />
    <x-credit-grid title="Crew" :credits="$person->crew" key-prefix="crew" />
    <x-credit-grid title="Cameos & guest spots" :credits="$person->cameos" key-prefix="cameo" />

    @if ($person->acting->isEmpty() && $person->crew->isEmpty() && $person->cameos->isEmpty())
        <p class="mt-12 text-center text-slate-400">No credits listed for {{ $person->name }} yet.</p>
    @endif
</div>
