@props([
    'label',
    'icon',
    'active' => false,
])

{{--
    The inside of a bottom-bar tab: the icon in its state pill, and the label under it.

    Its own component so <x-nav-tab> can render either an <a> or a <button> without duplicating this,
    and without resorting to a dynamic tag name that no editor or formatter can parse.
--}}

{{-- The pill behind the icon is the active marker, in the site's own pill language. --}}
<span @class([
        'flex h-8 w-16 items-center justify-center rounded-full transition',
        'bg-brand/15 text-brand' => $active,
        'text-slate-400 group-hover:bg-white/5 group-hover:text-white' => ! $active,
    ])>
    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon }}" />
    </svg>
</span>

<span @class([
        'text-[11px] font-semibold leading-none transition',
        'text-brand' => $active,
        'text-slate-400 group-hover:text-white' => ! $active,
    ])>{{ $label }}</span>
