@props(['item'])

{{-- A poster "card" for a movie or series. Links to the title's detail page. --}}
<a href="{{ $item->detailUrl() }}" wire:navigate class="group block">
    <div class="relative aspect-[2/3] overflow-hidden rounded-xl bg-night-2 shadow-lg shadow-black/40 ring-1 ring-white/10 transition duration-300 group-hover:-translate-y-1 group-hover:ring-brand/60">
        @if ($item->posterUrl())
            <img src="{{ $item->posterUrl('w342') }}" alt="{{ $item->title }}" loading="lazy"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            {{-- Fallback for titles TMDB has no poster for --}}
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-linear-to-br from-night-2 to-night-3 p-3 text-center">
                <span class="text-3xl opacity-50">🍿</span>
                <span class="line-clamp-3 text-xs font-medium text-slate-400">{{ $item->title }}</span>
            </div>
        @endif

        {{-- Darken + reveal the title on hover --}}
        <div class="pointer-events-none absolute inset-0 bg-linear-to-t from-black/85 via-black/10 to-transparent opacity-0 transition duration-300 group-hover:opacity-100"></div>
        <div class="absolute inset-x-0 bottom-0 translate-y-2 p-3 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100">
            <p class="line-clamp-2 text-sm font-semibold text-white">{{ $item->title }}</p>
        </div>
    </div>
</a>
