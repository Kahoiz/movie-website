{{-- A one-off message carried across a redirect, e.g. "we couldn't find that title".--}}
@if (session()->has('toast'))
    <div x-data="{ shown: true }" x-show="shown" x-cloak
         x-init="setTimeout(() => shown = false, 6000)"
         x-transition:leave="transition duration-300 ease-in"
         x-transition:leave-end="translate-y-2 opacity-0"
         role="status" aria-live="polite"
         class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-md items-center justify-between gap-4 rounded-2xl border border-white/10 bg-night-2/95 px-4 py-3 shadow-2xl shadow-black/50 backdrop-blur sm:inset-x-auto sm:right-6">
        <span class="text-sm text-slate-300">{{ session('toast') }}</span>

        <button type="button" x-on:click="shown = false" aria-label="Dismiss"
                class="shrink-0 rounded-full bg-white/10 p-1.5 text-slate-300 transition hover:bg-white/20 hover:text-white">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
