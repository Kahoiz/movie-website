{{--
    Primary navigation for phones and tablets, fixed to the bottom of the viewport.

    Below `lg` this replaces the top bar's nav entirely: the top of a phone screen is the hardest
    place on it to reach one-handed, and this app's whole scene is someone holding a phone on a sofa
    deciding what to watch. Above `lg` there is no thumb to reach with, a pointer is precise anywhere
    on screen, and the top bar takes the nav back.

    Four destinations, which is what fits at a comfortable tap size across a 320px screen. "Sign up"
    is deliberately not one of them — the sign-in page links to it, so registration stays one tap
    further away rather than costing a tab.

    Height is written down once, in the `pb-tabbar` / `bottom-tabbar` utilities in app.css; anything
    that would otherwise sit under this bar clears it with those.
--}}
@php
    // Icon paths share the stroke language of the rest of the site's icons: 24 box, round caps.
    $icons = [
        'home' => 'M3 12l9-9 9 9M5 10v10h4v-6h6v6h4V10',
        'search' => 'M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z',
        'heart' => 'M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 10-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z',
        'signIn' => 'M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3',
        'signOut' => 'M9 3H5a2 2 0 00-2 2v14a2 2 0 002 2h4M16 17l5-5-5-5M21 12H9',
    ];

    // Registration counts as "the account tab" too, so arriving there from the sign-in page doesn't
    // leave the bar showing nothing selected.
    $accountIsCurrent = request()->routeIs('login', 'register');
@endphp

<nav aria-label="Primary"
     class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-night/90 backdrop-blur-md lg:hidden">
    {{-- pb-safe keeps the tap targets clear of the iOS home indicator in standalone (PWA) mode. --}}
    <div class="pb-safe mx-auto flex max-w-md items-stretch px-2">
        <x-nav-tab label="Home" :icon="$icons['home']" :href="url('/')" :active="request()->is('/')" />

        <x-nav-tab label="Search" :icon="$icons['search']" :href="url('/search')" :active="request()->is('search')" />

        {{-- Shown to guests as well: tapping it sends them to sign in and back again, which is a
             better answer to "where are my saved titles?" than the tab not being there. --}}
        <x-nav-tab label="Wishlist" :icon="$icons['heart']" :href="url('/wishlist')" :active="request()->is('wishlist')" />

        @auth
            {{-- A form, not a link: logging out is a POST and carries a CSRF token. --}}
            <form method="POST" action="{{ route('logout') }}" class="flex flex-1">
                @csrf
                <x-nav-tab label="Log out" :icon="$icons['signOut']" />
            </form>
        @else
            <x-nav-tab label="Sign in" :icon="$icons['signIn']" :href="route('login')" :active="$accountIsCurrent" />
        @endauth
    </div>
</nav>
