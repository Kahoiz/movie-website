{{-- A one-off message carried across a redirect, e.g. "we couldn't find that title".--}}
@if (session()->has('toast'))
    <x-toast x-data="{ shown: true }" x-show="shown" x-cloak
             x-init="setTimeout(() => shown = false, 6000)"
             x-transition:leave="transition duration-300 ease-in"
             x-transition:leave-end="translate-y-2 opacity-0"
             role="status" aria-live="polite">
        <x-slot:message>{{ session('toast') }}</x-slot:message>

        <button type="button" x-on:click="shown = false" aria-label="Dismiss"
                class="shrink-0 rounded-full bg-white/10 p-1.5 text-slate-300 transition hover:bg-white/20 hover:text-white">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </x-toast>
@endif
