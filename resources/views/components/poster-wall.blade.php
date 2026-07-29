@props(['posters'])

{{--
    The resting state's backdrop: a slowly drifting wall of real posters from the catalogue you are
    about to narrow.

    Real artwork rather than a decorative gradient, because this is the one screen on the site with
    nothing of its own to show — and a wall of covers says "catalogue" before a word is read. It is
    also the only place a backdrop like this is affordable: the moment results exist, the posters
    ARE the content, and anything bright behind a dense poster grid turns the whole page to mud
    (the same reason the body's colour lives in the gutters). So this renders only at rest.

    Two things here are load-bearing and easy to undo by accident:

    1. **It bleeds past the content column.** The search view sits inside a `max-w-7xl` main, so a
       plain `inset-x-0` would give the wall hard vertical edges partway across the screen. The
       `left-1/2 w-screen -translate-x-1/2` breakout is what makes it full-width; the root element
       carries `overflow-x-clip` so that breakout can't produce a horizontal scrollbar.
    2. **Everything fades to transparent, never to night.** An opaque scrim would cover the body's
       fixed corner gradients and read as a grey box sitting on the page. The posters are faded out
       by a mask and the scrim never reaches full opacity, so the wall has no bottom edge — it just
       stops being there, and the site's own colour carries on underneath.

    The layers are separated because they can't share an element: `overflow-hidden` has to clip the
    tilt, the tilt is a static transform, and the drift animates a transform of its own.
--}}
<div aria-hidden="true"
     {{-- -top-8 cancels the main element's top padding so the wall meets the sticky header instead
          of leaving a band of bare page gradient between the two. --}}
     class="pointer-events-none absolute -top-8 left-1/2 -z-10 h-[28rem] w-screen -translate-x-1/2 overflow-hidden sm:h-[32rem]">
    <div class="w-[135%] -translate-x-[13%] -rotate-6">
        {{-- mask-fade-b is what ends the wall; without it the grid stops on a hard row edge. --}}
        <div class="poster-drift mask-fade-b grid grid-cols-6 gap-3 opacity-55 blur-[2px] sm:grid-cols-8 lg:grid-cols-12">
            @foreach ($posters as $poster)
                <img src="{{ $poster->posterUrl('w185') }}" alt="" width="185" height="278"
                     class="aspect-[2/3] w-full rounded-lg object-cover shadow-lg shadow-black/40">
            @endforeach
        </div>
    </div>

    {{-- Contrast for the heading and the bar. Semi-transparent all the way down, so it darkens the
         artwork without hiding the ground behind it. --}}
    <div class="absolute inset-0 bg-linear-to-b from-night/85 via-night/60 to-transparent"></div>
</div>
