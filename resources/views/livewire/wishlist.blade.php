<div>
    <header class="border-b border-white/10 pb-6">
        <p class="font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand">Saved by you</p>
        <h1 class="mt-2 font-display text-4xl font-bold sm:text-5xl">Your wishlist</h1>
    </header>

    @if ($movies->isEmpty() && $series->isEmpty())
        {{-- Nothing saved: point them back at the catalogue rather than showing empty sections. --}}
        <div class="mt-10 rounded-3xl border border-white/10 bg-night-2/60 px-6 py-16 text-center">
            <h2 class="mt-4 font-display text-2xl font-semibold">Nothing saved yet</h2>
            <p class="mx-auto mt-2 max-w-md text-slate-400">
                Browse a genre, open anything that catches your eye, and hit “Add to wishlist”.
            </p>
            <a href="{{ url('/') }}" wire:navigate
               class="mt-6 inline-flex items-center gap-2 rounded-full bg-linear-to-r from-brand to-brand-2 px-5 py-2.5 text-sm font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110">
                Start browsing
            </a>
        </div>
    @else
        {{-- Touch devices have no visible ×, so the gesture needs saying out loud. --}}
        <p class="mt-4 hidden text-sm text-slate-400 pointer-coarse:block">
            Hold a card to remove it.
        </p>

        @if ($movies->isNotEmpty())
            <section class="mt-10">
                <div class="flex items-baseline gap-3">
                    <h2 class="font-display text-2xl font-semibold sm:text-3xl">Movies</h2>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-slate-300">
                        {{ $movies->count() }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-5">
                    @foreach ($movies as $row)
                        <x-wishlist-card :item="$row['summary']" :item-id="$row['id']" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($series->isNotEmpty())
            <section class="mt-12">
                <div class="flex items-baseline gap-3">
                    <h2 class="font-display text-2xl font-semibold sm:text-3xl">Series</h2>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-slate-300">
                        {{ $series->count() }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-5">
                    @foreach ($series as $row)
                        <x-wishlist-card :item="$row['summary']" :item-id="$row['id']" />
                    @endforeach
                </div>
            </section>
        @endif
    @endif

    {{-- Undo toast. Removal is immediate on a long-press, so there has to be a way back. --}}
    @if ($lastRemoved)
        <div wire:key="undo-toast" x-data x-init="setTimeout(() => $wire.dismissUndo(), 6000)"
             class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-md items-center justify-between gap-4 rounded-2xl border border-white/10 bg-night-2/95 px-4 py-3 shadow-2xl shadow-black/50 backdrop-blur sm:inset-x-auto sm:right-6">
            <span class="text-sm text-slate-300">
                Removed <span class="font-semibold text-white">{{ $lastRemovedTitle ?? 'that title' }}</span>
            </span>
            <button type="button" wire:click="undoRemove"
                    class="shrink-0 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-white/20">
                Undo
            </button>
        </div>
    @endif
</div>
