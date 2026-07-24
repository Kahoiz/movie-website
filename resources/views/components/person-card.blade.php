@props(['person', 'placeholder' => '🎭'])

{{-- A headshot "card" for a cast or crew member: photo (or emoji fallback), name, and role. --}}
<div class="text-center">
    <div class="aspect-[2/3] overflow-hidden rounded-xl bg-night-2 shadow-lg shadow-black/40 ring-1 ring-white/10">
        @if ($person->profileUrl())
            <img src="{{ $person->profileUrl() }}" alt="{{ $person->name }}" loading="lazy"
                 class="h-full w-full object-cover">
        @else
            <div class="flex h-full w-full items-center justify-center bg-linear-to-br from-night-2 to-night-3">
                <span class="text-3xl opacity-50">{{ $placeholder }}</span>
            </div>
        @endif
    </div>
    <p class="mt-2 text-sm font-semibold text-slate-200">{{ $person->name }}</p>
    @if ($person->role !== '')
        <p class="text-xs text-slate-400">{{ $person->role }}</p>
    @endif
</div>
