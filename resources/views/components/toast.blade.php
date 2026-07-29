{{--
    The shell every toast in the app shares: where it sits, and what it looks like.

    Only the shell. What a toast *does* differs — the flash toast is a session message that dismisses
    itself in the browser, the wishlist's undo toast is Livewire state with a server action behind it
    — so behaviour stays with each caller and arrives here as attributes and slots.

    Extracted because the positioning is a decision, not a coincidence: these are fixed to the bottom
    of the viewport, which means they have to clear the tab bar below `lg` (`bottom-tabbar`, defined
    once in app.css) and sit normally above it. That rule was written out twice and had to be edited
    in both places the first time the bar's height changed.

    $message is the text; the default slot is the action beside it.
--}}
<div {{ $attributes->merge(['class' => 'bottom-tabbar fixed inset-x-4 z-50 mx-auto flex max-w-md items-center justify-between gap-4 rounded-2xl border border-white/10 bg-night-2/95 px-4 py-3 shadow-2xl shadow-black/50 backdrop-blur sm:inset-x-auto sm:right-6 lg:bottom-4']) }}>
    <span class="text-sm text-slate-300">{{ $message }}</span>

    {{ $slot }}
</div>
