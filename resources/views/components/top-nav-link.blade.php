@props([
    'label',
    'href',
    'active' => false,
    'icon' => null,
])

{{--
    One destination in the desktop top bar — the `lg`-and-up counterpart to <x-nav-tab>.

    Exists so "where am I" is decided once. The active treatment was previously repeated inline per
    link, which is three chances to change two of them and forget the third.
--}}
<a href="{{ $href }}" wire:navigate
   @if ($active) aria-current="page" @endif
   {{ $attributes->merge(['class' => 'shrink-0 rounded-full px-3 py-2 transition '.($active
       ? 'bg-white/10 text-white'
       : 'text-slate-300 hover:bg-white/10 hover:text-white')]) }}>
    @if ($icon)
        <span class="flex items-center gap-1.5">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}" />
            </svg>
            {{ $label }}
        </span>
    @else
        {{ $label }}
    @endif
</a>
