@props(['item', 'itemId'])

{{--
    A poster card with a remove control.

    Fine pointers (mouse) get an always-visible ×. Coarse pointers (finger) get a clean card and
    press-and-hold instead — but the × stays in the DOM, hidden and click-through, so keyboard and
    screen-reader users on touch devices still have a real control to reach. Hiding it outright
    would leave them no way to remove anything.
--}}
<div wire:key="wishlist-card-{{ $itemId }}"
     x-data="{ timer: null, fired: false }"
     {{-- Press and hold removes. Any movement cancels it, so scrolling with a finger that happens
          to start on a poster can never delete the title underneath it. --}}
     x-on:touchstart="fired = false; timer = setTimeout(() => { fired = true; $wire.remove({{ $itemId }}) }, 500)"
     x-on:touchmove="clearTimeout(timer)"
     x-on:touchend="clearTimeout(timer)"
     x-on:touchcancel="clearTimeout(timer)"
     {{-- Long-press on a link otherwise opens the browser's own "Open in new tab / Copy link" sheet. --}}
     x-on:contextmenu.prevent
     {{-- The browser still fires a click after the hold; without this, removing also navigates. --}}
     x-on:click.capture="if (fired) { $event.preventDefault(); $event.stopPropagation(); fired = false }"
     class="relative select-none [-webkit-touch-callout:none]">

    <x-media-card :item="$item" />

    <button type="button" wire:click="remove({{ $itemId }})"
            aria-label="Remove {{ $item->title }} from your wishlist"
            class="absolute right-2 top-2 z-10 grid h-8 w-8 place-items-center rounded-full bg-night/80 text-slate-200 ring-1 ring-white/20 backdrop-blur transition hover:bg-pop hover:text-white focus-visible:opacity-100
                   pointer-coarse:pointer-events-none pointer-coarse:opacity-0
                   pointer-coarse:focus-visible:pointer-events-auto pointer-coarse:focus-visible:opacity-100">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>
