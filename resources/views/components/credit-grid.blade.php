@props([
    'title',
    'credits',
    'keyPrefix' => 'credit',
    'limit' => 24,
])

{{-- A titled grid of a person's credits. Renders nothing at all when they have none of this kind,
     so an actor with no crew work doesn't get an empty "Crew" heading.

     Filmographies run to hundreds of entries, so the grid is capped and the heading carries the
     real total rather than pretending the shown count is all of them. --}}
@if ($credits->isNotEmpty())
    <section class="mt-12">
        <div class="flex items-baseline gap-3">
            <h2 class="font-display text-2xl font-semibold sm:text-3xl">{{ $title }}</h2>
            <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-slate-300">
                {{ $credits->count() }}
            </span>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
            @foreach ($credits->take($limit) as $credit)
                <x-media-card :item="$credit['summary']" :subtitle="$credit['role']"
                              wire:key="{{ $keyPrefix }}-{{ $credit['summary']->mediaType->value }}-{{ $credit['summary']->id }}" />
            @endforeach
        </div>

        @if ($credits->count() > $limit)
            <p class="mt-4 text-sm text-slate-500">
                Showing the {{ $limit }} most popular of {{ $credits->count() }}.
            </p>
        @endif
    </section>
@endif
