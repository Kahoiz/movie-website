@props(['person', 'placeholder' => '🎭'])

{{-- A headshot "card" for a cast or crew member: photo (or emoji fallback), name, and role.
     Links through to the person's own page. --}}
<a href="{{ $person->personUrl() }}" wire:navigate class="group block text-center">
    <div class="aspect-[2/3] overflow-hidden rounded-xl bg-night-2 shadow-lg shadow-black/40 ring-1 ring-white/10 transition duration-300 group-hover:-translate-y-1 group-hover:ring-brand/60">
        @if ($person->profileUrl())
            {{-- Intrinsic size of TMDB's w342 headshot; see x-media-card for why it's declared. --}}
            <img src="{{ $person->profileUrl() }}" alt="{{ $person->name }}" loading="lazy"
                 width="342" height="513"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center bg-linear-to-br from-night-2 to-night-3">
                <span class="text-3xl opacity-50">{{ $placeholder }}</span>
            </div>
        @endif
    </div>
    <p class="mt-2 text-sm font-semibold text-slate-200 transition group-hover:text-white">{{ $person->name }}</p>
    @if ($person->role !== '')
        <p class="text-xs text-slate-400">{{ $person->role }}</p>
    @endif
</a>
