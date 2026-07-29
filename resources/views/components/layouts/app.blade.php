<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Browse movies and series by genre, and build your wishlist — powered by TMDB.">

    <title>{{ $title ?? 'CouchPotato — Movies & Series' }}</title>

    {{-- Browser tab. The .ico is declared as well as the PNGs because browsers and crawlers request
         /favicon.ico regardless of what the markup says. --}}
    <link rel="icon" href="{{ url('/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ url('/icons/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ url('/icons/favicon-16.png') }}">

    {{-- Installable to a phone's home screen. theme-color matches the sticky header so the status
         bar blends into it rather than showing a seam. --}}
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    <meta name="theme-color" content="#0b1020">

    {{-- iOS ignores the manifest's icons and standalone flag; these are its equivalents. --}}
    <link rel="apple-touch-icon" href="{{ url('/icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="CouchPotato">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- overflow-x-clip, not hidden: `clip` doesn't create a scroll container, so the sticky header
     and the fixed tab bar keep working, while a full-bleed backdrop that breaks out of the content
     column still can't produce a horizontal scrollbar. --}}
<body class="pb-tabbar min-h-screen overflow-x-clip font-sans text-slate-100 antialiased lg:pb-0">
    {{-- Sticky, translucent top bar --}}
    <header class="sticky top-0 z-40 border-b border-white/10 bg-night/80 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ url('/') }}" class="group flex items-center gap-2" wire:navigate>
                <span class="text-gradient font-display text-xl font-bold tracking-tight sm:text-2xl">CouchPotato</span>
            </a>

            {{-- Above `lg` only. Below it the primary navigation lives in the bottom tab bar, where a
                 thumb can reach it — see <x-bottom-nav>. Keeping both would be two answers to the
                 same question, and the top bar is the one a phone can't comfortably reach. --}}
            <nav class="hidden items-center gap-2 whitespace-nowrap text-sm font-medium lg:flex">
                {{-- A link rather than a search field: the search surface has no free-text input to
                     hand a query to, so a box here would only promise one. --}}
                <x-top-nav-link label="Search" :href="url('/search')" :active="request()->is('search')"
                                icon="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />

                <x-top-nav-link label="Home" :href="url('/')" :active="request()->is('/')" />

                @auth
                    <x-top-nav-link label="Wishlist" :href="url('/wishlist')" :active="request()->is('wishlist')" />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="shrink-0 rounded-full px-3 py-2 text-slate-300 transition hover:bg-white/10 hover:text-white">
                            Log out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" wire:navigate
                       class="shrink-0 rounded-full px-3 py-2 text-slate-300 transition hover:bg-white/10 hover:text-white">
                        Sign in
                    </a>
                    <a href="{{ route('register') }}" wire:navigate
                       class="shrink-0 rounded-full bg-linear-to-r from-brand to-brand-2 px-4 py-2 font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110">
                        Sign up
                    </a>
                @endauth
            </nav>

            {{-- Below `lg` the nav has moved to the bottom bar, so this is what keeps the top bar
                 from being an empty band: for a signed-in visitor it confirms who they are (which
                 the icon-only Log out tab doesn't say), and for a guest it carries Sign up — the
                 one destination the four-tab bar deliberately leaves out. --}}
            @auth
                <span class="text-sm text-slate-400 lg:hidden">
                    Hi, <span class="font-semibold text-slate-200">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                </span>
            @else
                <a href="{{ route('register') }}" wire:navigate
                   class="shrink-0 rounded-full bg-linear-to-r from-brand to-brand-2 px-4 py-1.5 text-sm font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110 lg:hidden">
                    Sign up
                </a>
            @endauth

        </div>
    </header>

    {{-- Page content --}}
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>

    <x-bottom-nav />

    {{-- Explains a redirect the visitor didn't ask for. Lives in the layout because the page that
         sent them here is not the page that shows it. --}}
    <x-flash-toast />

    {{-- Footer with the attribution TMDB's terms require --}}
    <footer class="mt-16 border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-8 text-sm text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="flex items-center gap-2">
                <span class="font-display font-semibold text-slate-200">CouchPotato</span>
                <span class="text-slate-500">· your next binge, sorted.</span>
            </p>
            <p class="text-slate-500">
                Data provided by
                <a href="https://www.themoviedb.org" target="_blank" rel="noopener"
                   class="text-slate-300 underline decoration-dotted underline-offset-2 hover:text-white">TMDB</a>.
                This product uses the TMDB API but is not endorsed or certified by TMDB.
            </p>
        </div>
    </footer>
</body>
</html>
