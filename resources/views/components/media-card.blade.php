@props(['item', 'subtitle' => null])

{{-- A poster "card" for a movie or series. Links to the title's detail page. --}}
<a href="{{ $item->detailUrl() }}" wire:navigate {{ $attributes->merge(['class' => 'group block']) }}>
    <div class="relative aspect-[2/3] overflow-hidden rounded-xl bg-night-2 shadow-lg shadow-black/40 ring-1 ring-white/10 transition duration-300 group-hover:-translate-y-1 group-hover:ring-brand/60">
        @if ($item->posterUrl())
            {{-- Intrinsic size of TMDB's w342 poster. The wrapper's aspect ratio already reserves
                 the space, so this is belt-and-braces: it keeps the box correct if the stylesheet
                 is slow or blocked, and saves the browser guessing. --}}
            <img src="{{ $item->posterUrl('w342') }}" alt="{{ $item->title }}" loading="lazy"
                 width="342" height="513"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            {{-- Fallback for titles TMDB has no poster for --}}
            <div class="flex h-full w-full items-center justify-center bg-linear-to-br from-night-2 to-night-3">
                <span class="text-3xl opacity-50">🍿</span>
            </div>
        @endif
    </div>

    {{-- Title is always visible (including on touch devices, which have no hover) --}}
    <p class="mt-2 line-clamp-2 text-sm font-medium text-slate-300 transition group-hover:text-white">
        {{ $item->title }}
    </p>

    {{-- Optional second line: on a person's page this is the character played or the job done. --}}
    @if ($subtitle)
        <p class="line-clamp-1 text-xs text-slate-500">{{ $subtitle }}</p>
    @endif
</a>
