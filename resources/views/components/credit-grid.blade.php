@props([
    'title',
    'credits',
    'keyPrefix' => 'credit',
    'primary' => false,
    'expanded' => false,
    'limit' => null,
])

{{-- A titled grid of a person's credits. Renders nothing at all when they have none of this kind,
     so an actor with no crew work doesn't get an empty "Crew" heading.

     Two sizes, chosen by what the person is known for (see PersonDetail::filmography). At one size
     the page was three interchangeable walls of posters with only a heading between them, and an
     actor's handful of producer credits carried the same weight as the roles they are famous for.
     The primary section keeps full-size artwork; the rest get more, smaller cards per row.

     Filmographies run to hundreds of entries, so each grid opens capped — but capping is only
     reasonable if the rest is still reachable, hence the toggle. It drives PersonShow's expanded
     state, so this component only makes sense inside that page. --}}
@php
    // Secondary sections show more titles in less height, so demoting one doesn't hide half of it.
    $initialLimit = $limit ?? ($primary ? 24 : 16);
    $shown = $expanded ? $credits->count() : $initialLimit;
@endphp

@if ($credits->isNotEmpty())
    <section class="{{ $primary ? 'mt-12' : 'mt-10' }}" aria-labelledby="{{ $keyPrefix }}-heading">
        <div class="flex items-baseline gap-3">
            {{-- The count is a pill for sighted readers and part of the heading for everyone else,
                 so it isn't announced as a bare number floating after the section name. --}}
            <h2 id="{{ $keyPrefix }}-heading" @class([
                'font-display font-semibold',
                'text-2xl sm:text-3xl' => $primary,
                'text-lg text-slate-300 sm:text-xl' => ! $primary,
            ])>
                {{ $title }}
                <span class="sr-only">— {{ $credits->count() }} credits</span>
            </h2>
            <span aria-hidden="true" @class([
                'rounded-full bg-white/10 font-semibold text-slate-300',
                'px-3 py-1 text-sm' => $primary,
                'px-2.5 py-0.5 text-xs' => ! $primary,
            ])>
                {{ $credits->count() }}
            </span>
        </div>

        <div id="{{ $keyPrefix }}-grid" @class([
            'mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6' => $primary,
            'mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-8' => ! $primary,
        ])>
            @foreach ($credits->take($shown) as $credit)
                <x-media-card :item="$credit['summary']" :subtitle="$credit['role']"
                              wire:key="{{ $keyPrefix }}-{{ $credit['summary']->mediaType->value }}-{{ $credit['summary']->id }}" />
            @endforeach
        </div>

        @if ($credits->count() > $initialLimit)
            <div class="mt-6 flex flex-col items-center gap-2">
                @unless ($expanded)
                    <p class="text-sm text-slate-500">
                        Showing the {{ $initialLimit }} most popular of {{ $credits->count() }}.
                    </p>
                @endunless

                <button type="button" wire:click="toggleSection('{{ $keyPrefix }}')"
                        wire:loading.attr="disabled" wire:target="toggleSection"
                        aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                        aria-controls="{{ $keyPrefix }}-grid"
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-sm font-semibold text-slate-200 transition hover:border-brand/50 hover:text-white disabled:opacity-60">
                    {{ $expanded ? 'Show fewer' : 'Show all '.$credits->count() }}
                    <svg @class(['h-4 w-4 transition', 'rotate-180' => $expanded]) fill="none" stroke="currentColor"
                         viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>
        @endif
    </section>
@endif
