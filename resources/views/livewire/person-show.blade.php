<div>
    {{-- Colour wash taken from the person's own headshot, blown up and blurred past recognition.

         TMDB's person endpoint has no backdrop, and the obvious substitute — a still borrowed from
         their best-known credit — is a picture of *something else*: at full strength two
         unrecognisable co-stars sat larger and more central than the subject's own portrait, and
         blurred far enough to fix that it stopped being worth its download. Their headshot is
         already on the page, cannot possibly show a stranger, and gives every person's page a
         palette drawn from their own photograph.

         Deliberately not wrapped in an opaque `bg-night` layer the way the title pages are: that
         exists there to stop real artwork meeting the body's coloured edge gradients in a seam, but
         here it would mask the site's own colour and put a grey smudge in its place. The wash is
         masked to fade out instead, so it tints the top of the page and the brand gradient carries
         on underneath. Scaled up because a blur samples past its own edges. --}}
    @if ($person->profileUrl())
        <div aria-hidden="true"
             class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-[70vh] overflow-hidden"
             style="-webkit-mask-image: linear-gradient(to bottom, #000 25%, transparent); mask-image: linear-gradient(to bottom, #000 25%, transparent);">
            <img src="{{ $person->profileUrl('w342') }}" alt="" width="342" height="513"
                 class="h-full w-full scale-150 object-cover opacity-50 blur-3xl saturate-150">
        </div>
    @endif

    {{-- Breadcrumb --}}
    <a href="{{ url('/') }}" wire:navigate
       class="inline-flex items-center gap-1 text-sm font-medium text-slate-400 transition hover:text-white">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
        Home
    </a>

    {{-- Profile: headshot alongside name and key facts --}}
    <section class="mt-6 flex flex-col gap-6 sm:flex-row sm:gap-8">
        <div class="w-44 shrink-0 self-center sm:w-56 sm:self-start lg:w-64">
            <div class="aspect-[2/3] overflow-hidden rounded-2xl bg-night-3 shadow-2xl shadow-black/60 ring-1 ring-white/10">
                @if ($person->profileUrl())
                    <img src="{{ $person->profileUrl() }}" alt="{{ $person->name }}"
                         width="342" height="513"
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

            <h1 class="mt-2 font-display text-4xl font-bold leading-tight sm:text-5xl lg:text-6xl">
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
                        {{-- Decorative: the separators are read out as "middle dot" otherwise. --}}
                        @if (! $loop->first)
                            <span aria-hidden="true" class="text-slate-600">·</span>
                        @endif
                        <span>{{ $fact }}</span>
                    @endforeach
                </div>
            @endif

            {{-- The titles that actually identify them, next to their face — so recognition happens
                 before the visitor starts scrolling through ninety posters. Selected on billing and
                 vote count rather than the filmography's popularity (see PersonDetail), so this is a
                 genuinely different cut of their work and not the grid's first row repeated. --}}
            @if ($person->knownFor->isNotEmpty())
                <div class="mt-7">
                    <h2 class="font-display text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                        Known for
                    </h2>

                    {{-- Four is what a phone fits across. From `lg` the headshot sits alongside and
                         the column is far wider than four posters need, so the last two are revealed
                         instead of leaving a gap. Hidden with CSS rather than sliced in PHP, so one
                         cached response serves every width. --}}
                    <div class="mt-3 flex gap-3 sm:gap-4">
                        @foreach ($person->knownFor as $credit)
                            <div @class([
                                'w-20 sm:w-24 lg:w-32',
                                'hidden lg:block' => $loop->index === 4,
                                'hidden xl:block' => $loop->index === 5,
                            ])>
                                <x-media-card :item="$credit['summary']"
                                              wire:key="known-{{ $credit['summary']->mediaType->value }}-{{ $credit['summary']->id }}" />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Filmography, split by how they were involved and ordered by what they are known for, so a
         director's page leads with what they directed. The first section with anything in it gets
         full-size artwork and the rest are rendered smaller — see PersonDetail::filmography. --}}
    @foreach ($person->filmography() as $section)
        <x-credit-grid :title="$section['title']" :credits="$section['credits']"
                       :key-prefix="$section['key']" :primary="$section['primary']"
                       :expanded="in_array($section['key'], $expanded, true)" />
    @endforeach

    @if ($person->acting->isEmpty() && $person->crew->isEmpty() && $person->cameos->isEmpty())
        {{-- Nothing to show. Matches the wishlist's empty state rather than leaving a bare line of
             text under an otherwise complete-looking page. --}}
        <div class="mt-10 rounded-3xl border border-white/10 bg-night-2/60 px-6 py-16 text-center">
            <h2 class="font-display text-2xl font-semibold">No credits listed</h2>
            <p class="mx-auto mt-2 max-w-md text-slate-400">
                TMDB has nothing on file for {{ $person->name }} yet. Talk shows, news and reality
                appearances are left out, so a career made up only of those lands here too.
            </p>
            <a href="{{ url('/') }}" wire:navigate
               class="mt-6 inline-flex items-center gap-2 rounded-full bg-linear-to-r from-brand to-brand-2 px-5 py-2.5 text-sm font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110">
                Back to browsing
            </a>
        </div>
    @endif
</div>
