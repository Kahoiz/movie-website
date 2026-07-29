# Requirements Checklist

Scope covers **both movies and series**. Series use TMDB's TV endpoints, which have their own
genre list — so a genre is only shown for series when TMDB offers an equivalent
Genre names may map (e.g. Action → "Action & Adventure", War → "War & Politics").

Legend: `[x]` done · `[~]` partial / blocked on a page not built yet · `[ ]` not started.

## Frontpage (`/`) — ✅ built
- [x] Showcase these 9 genres: Action, Comedy, Thriller, War, Romance, Drama, Crime, Documentary, Horror
- [x] Show each genre for **movies**, and for **series** where TMDB has an equivalent TV genre (Movies/Series toggle)
- [x] Each genre shows its **title** and the **total count** (of movies / of series)
- [x] Show a few titles per genre (horizontal carousel with arrow controls)
- [x] Each title shows its **title/name** and **cover**
- [x] Clicking a title redirects to its full info page
- [x] A button next to the genre title links to the complete list for that genre ("See all →")

## Genre page (movies: `/genre/movie/{id}` · series: `/genre/tv/{id}`) — ✅ built
- [x] Show the genre **title** and **total count**
- [x] List all titles with **title/name** and **cover** (paginated)
- [x] Clicking a title redirects to its full info page

## Detail page (movie: `/movie/{id}` · series: `/series/{id}`) — ✅ built
- [x] Title / name
- [x] Description
- [x] Release year (movie release date / series first air date)
- [x] Cover
- [x] Backdrop (background image)
- [x] Genre(s)
- [x] Actors and Directors (for series: cast + creators/directors)
- [x] Add to the wishlist
- [x] Remove from the wishlist _(same button toggles: 🤍 "Add to wishlist" ↔ ❤️ "Remove from wishlist")_

## Wishlist page (`/wishlist`) — ✅ built
- [x] List all wishlisted titles (movies and series) with **title/name** and **cover** _(stacked
  Movies and Series sections, each with a count; a section is omitted when it has nothing in it)_
- [x] Clicking a title redirects to its full info page
- [x] Remove a title from the wishlist _(× on the poster with a mouse; press-and-hold on touch, with
  an undo toast — the × stays reachable by keyboard/screen reader on touch devices)_

## Extras (agreed additions beyond the brief)
- [x] User registration
- [x] User login / logout (minimal, no email verification or password reset)
- [x] Wishlist stored in the database (MariaDB), scoped per user _(`wishlist_items` table +
  `WishlistItem` model, written from the detail page)_
- [x] Wishlist records the media type (movie vs. series) alongside the id _(stored and cast to
  `MediaType`; part of the unique key, with an `ofType()` scope to list the two separately)_
- [x] Wishlist actions require an authenticated user (guests redirected to login, then returned to
  the title they were viewing)

## Design (brief guidelines)
- [x] Colourful, playful visual style _(theme established; carried onto remaining pages as built)_
- [x] Responsive across mobile, tablet, and desktop _(home, genre, detail and wishlist all verified
  on a real phone — incl. always-visible card titles for touch and the press-and-hold remove
  gesture)_
- [x] **Thumb-reach navigation below `lg`** — on phones and tablets the primary navigation is a
  fixed bottom tab bar (Home, Search, Wishlist, Sign in/Log out) rather than a top bar, including
  the iOS home-indicator inset so it stays usable in installed (standalone) mode. Desktop keeps the
  top bar.

## Delivery
- [ ] GitHub repository
- [x] README with setup + run instructions _(`README.md`; `.env.example` now matches the MariaDB
  service in `docker-compose.yaml` rather than shipping the Laravel default of SQLite)_

## Complementary / stretch ideas (nice-to-have, not committed)
Built only if time allows, after the committed scope above is complete.
- [ ] **Infinite scroll / load-more** — reaching the end of a genre carousel (right arrow) loads the
  next page and appends; and/or infinite scroll on the genre page instead of Prev/Next
- [x] **Advanced search / discover** _(built — `/search`, linked from every page)_ — narrow the
  catalogue by several parameters at once, plural or ranged where it makes sense, results in the
  same card grid:
  - [x] One or more **genres**, with an Any/All toggle that appears once two are chosen. Defaults to
    **All**, so every filter added makes the result set smaller
  - [x] One or more **actors** (or crew), added by typing a name and picking from suggestions —
    resolved to TMDB person ids, since TMDB has no filter-by-actor-name
  - [x] **Release year** range, **minimum rating**, **length**, **original language**, **sort order**
  - [x] Movies / Series toggle that re-points chosen genres at the other type's equivalent ids
  - [x] Every parameter in the URL, so an assembled search is shareable and back-button friendly
  - [x] Opens as a working surface: with nothing narrowed it shows what is popular, with the filter
    rail and sort control already to hand
  - [x] Designed zero-result state that offers the loosest filter to drop, over a poster backdrop
  - **Deliberately not built: free-text title search.** This narrows by what titles *are*, not by
    what they are called. Carrying TMDB's separate, almost filter-less `/search` endpoint alongside
    discover added a seam for every combination without adding a job the detail, genre and person
    pages don't already cover.
  - **TMDB gap handled rather than exposed:** its TV discover has no cast parameter at all, so
    "series with this actor" is answered from the actors' own credit lists, intersected — with a
    notice saying so, since that route also returns crew and guest credits.

- [ ] **Rich hover preview** — hovering a poster reveals a summary card: overview, runtime,
  genre(s), age / content rating (e.g. PG-13), rating score, release year, and more
- [x] **Person page (actors & directors)** _(built)_ — clicking a cast or crew member opens their own page
  (`/person/{id}`) showing their photo, bio, and known-for filmography: for an actor, the movies and
  series they've starred in; for a director/creator, the productions they've made. Backed by TMDB's
  `/person/{id}` with `append_to_response=combined_credits`, with each credit linking back to its
  detail page. Cast/crew cards on the detail page become links into this page.
- [x] **"More like this" bar** _(built)_ — on a title's detail page, a carousel of similar/recommended
  titles ("other movies like the one you're viewing"), from TMDB's recommendations appended to the
  detail request (`append_to_response=credits,videos,recommendations`) for both movies and series,
  rendered with the existing media-card carousel and linking to each title's detail page. Credits
  without a poster are dropped, so the row never shows placeholder cards.
- [x] **Installable PWA** _(built, verified installing on a real phone, with the couch-potato
  artwork as the app icon)_ — a web app manifest (name, 192/512/maskable icons, `theme-color`,
  `display: standalone`), an `apple-touch-icon` (iOS ignores manifest icons), and a minimal service
  worker so the site can be added to a phone's home screen and launched chrome-less with a splash
  screen. Optionally cache-first for the Vite build output and `image.tmdb.org` posters, which are
  immutable and the bulk of the bytes. Already served over HTTPS via the Tailscale sidecar, which a
  PWA requires. **Constraint: the service worker must never cache HTML.** Livewire embeds a
  component snapshot + checksum in the page and Blade embeds a per-session CSRF token, so a stale
  cached document breaks `wire:click` and 419s every POST (logout, login, register). Navigation
  requests stay network-only. Offline *wishlist* is explicitly out of scope — it would need an
  IndexedDB mirror and background sync against a deliberately server-scoped, per-user table.
