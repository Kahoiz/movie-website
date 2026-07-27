@props(['item', 'itemId'])

{{--
    A poster card with a remove control.

    Fine pointers (mouse) get an always-visible ×. Coarse pointers (finger) get a clean card and
    press-and-hold instead — but the × stays in the DOM, hidden and click-through, so keyboard and
    screen-reader users on touch devices still have a real control to reach. Hiding it outright
    would leave them no way to remove anything.

    The hold behaviour lives in the `holdToRemove` Alpine component in resources/js/app.js.
--}}
<div wire:key="wishlist-card-{{ $itemId }}"
     x-data="holdToRemove({{ $itemId }})"
     x-on:touchstart="start()"
     x-on:touchmove="cancel()"
     x-on:touchend="cancel()"
     x-on:touchcancel="cancel()"
     {{-- Long-press on a link otherwise opens the browser's own "Open in new tab / Copy link" sheet. --}}
     x-on:contextmenu.prevent
     x-on:click.capture="swallowClick($event)"
     {{-- Dips under the finger the instant it lands, then shrinks away once the press commits. --}}
     :class="removing ? 'scale-[0.85] opacity-0' : (holding ? 'scale-[0.96]' : '')"
     class="relative select-none transition duration-200 ease-out [-webkit-touch-callout:none]">

    <x-media-card :item="$item" />

    {{--
        Hold indicator. Kept in the DOM at opacity-0 rather than x-show: an element going from
        display:none can't transition, and the ring's animation needs to start the moment it appears.
    --}}
    <div aria-hidden="true"
         :class="(holding || removing) ? 'opacity-100' : 'opacity-0'"
         class="pointer-events-none absolute inset-0 z-20 grid place-items-center transition-opacity duration-150">
        <div class="relative grid h-16 w-16 place-items-center rounded-full bg-night/85 ring-1 ring-white/10 backdrop-blur-sm">
            {{-- -rotate-90 so the sweep starts at twelve o'clock rather than three. --}}
            <svg class="absolute inset-0 h-16 w-16 -rotate-90" viewBox="0 0 48 48" fill="none">
                <circle cx="24" cy="24" r="20" stroke="currentColor" stroke-width="3" class="text-white/15" />
                <circle cx="24" cy="24" r="20" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                        class="text-pop hold-ring" :class="holding && 'hold-ring--running'" />
            </svg>

            <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
        </div>
    </div>

    <button type="button" wire:click="remove({{ $itemId }})"
            aria-label="Remove {{ $item->title }} from your wishlist"
            class="absolute right-2 top-2 z-30 grid h-8 w-8 place-items-center rounded-full bg-night/80 text-slate-200 ring-1 ring-white/20 backdrop-blur transition hover:bg-pop hover:text-white focus-visible:opacity-100
                   pointer-coarse:pointer-events-none pointer-coarse:opacity-0
                   pointer-coarse:focus-visible:pointer-events-auto pointer-coarse:focus-visible:opacity-100">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>
