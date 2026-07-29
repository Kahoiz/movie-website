@props([
    'label',
    'remove',
    'tone' => 'value',
    'image' => null,
    'detail' => null,
])

{{--
    One applied filter, sitting in the search bar.

    The colour is the filter's kind, not decoration: with five or six chips in a row, hue is what
    lets a visitor find the actor among the genres without reading every one. Only the two kinds
    that arrive in bulk get a colour — a genre is grape, a person is blue — while everything that is
    a single plain value (a year range, a rating floor, a length, a language) stays uncoloured,
    because you can only ever have one of each and hue would be telling you nothing.

    $remove is the Livewire call that takes it off, e.g. "removePerson(2037)".
--}}
@php
    $tones = [
        'genre' => 'bg-grape/25 text-violet-200 ring-grape/50 hover:bg-grape/35',
        'person' => 'bg-sky/25 text-blue-100 ring-sky/50 hover:bg-sky/35',
        'value' => 'bg-white/10 text-slate-200 ring-white/15 hover:bg-white/15',
    ];
@endphp

<button type="button" wire:click="{{ $remove }}"
        {{ $attributes->merge(['class' => 'group/chip inline-flex max-w-full items-center gap-1.5 rounded-full py-1 pl-1 pr-2 text-sm font-medium ring-1 transition '.$tones[$tone]]) }}>
    @if ($image)
        <img src="{{ $image }}" alt="" width="48" height="48" loading="lazy"
             class="-my-0.5 h-6 w-6 shrink-0 rounded-full object-cover ring-1 ring-white/20">
    @else
        {{-- Keeps the pill's left inset identical whether or not there is a face in it. --}}
        <span class="w-1"></span>
    @endif

    <span class="truncate">{{ $label }}</span>

    @if ($detail)
        <span class="hidden shrink-0 opacity-60 sm:inline">{{ $detail }}</span>
    @endif

    {{-- The whole chip is the remove control, so this is the affordance rather than a second button:
         a nested button would be unreachable by keyboard inside another one. --}}
    <svg class="h-3.5 w-3.5 shrink-0 opacity-50 transition group-hover/chip:opacity-100" fill="none"
         stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
    </svg>

    <span class="sr-only">Remove filter</span>
</button>
