@props([
    'label',
    'icon',
    'active' => false,
    'href' => null,
])

{{--
    One destination in the bottom tab bar.

    Renders as a link, or as a submit button when no $href is given — which is what the log-out tab
    needs, since logging out is a POST with a CSRF token and can't be an anchor. Both branches share
    their sizing classes and their whole interior (<x-nav-tab.body>), so the two cannot drift apart.

    Written as two explicit branches rather than one element with a computed tag name: a dynamic
    `<{{ $tag }}>` works at runtime but no editor, formatter or linter can parse it.

    The label is never hidden. Icon-only tabs are a guessing game for anyone who doesn't already know
    the app, and there is room for six characters under a 24px icon.
--}}
@php
    $shape = 'group flex flex-1 flex-col items-center justify-center gap-1 py-2 transition';
@endphp

@if ($href !== null)
    <a href="{{ $href }}" wire:navigate
       @if ($active) aria-current="page" @endif
       {{ $attributes->merge(['class' => $shape]) }}>
        <x-nav-tab.body :label="$label" :icon="$icon" :active="$active" />
    </a>
@else
    <button type="submit" {{ $attributes->merge(['class' => $shape]) }}>
        <x-nav-tab.body :label="$label" :icon="$icon" :active="$active" />
    </button>
@endif
