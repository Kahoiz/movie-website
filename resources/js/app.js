/**
 * Register the service worker that makes the site installable.
 *
 * It is served from public/ rather than bundled, so its URL stays stable and sits at the root —
 * a worker's scope can't be broader than its own path, and this one needs to cover the whole site.
 */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            // A failed registration must never take the page down with it.
            console.warn('Service worker registration failed:', error);
        });
    });
}

/**
 * How long a wishlist card must be held before it is removed.
 *
 * MUST match the `hold-progress` keyframe duration in resources/css/app.css — this timer is what
 * commits the removal; the ring only visualises it.
 */
const HOLD_MS = 500;

/** How long the card's exit animation runs before the server is told (see .duration-200 on the card). */
const EXIT_MS = 180;

/**
 * Press-and-hold-to-remove for wishlist cards on touch devices.
 *
 * Deliberately bound to touch events only, so holding a mouse button never deletes anything — fine
 * pointers get the always-visible × instead.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('holdToRemove', (id) => ({
        /** True while a press is building; drives the badge and the progress ring. */
        holding: false,
        /** True once committed; drives the card's exit animation. */
        removing: false,
        /** Set when a press completed, so the click the browser fires afterwards can be swallowed. */
        fired: false,
        timer: null,

        start() {
            if (this.removing) return;

            this.fired = false;
            this.holding = true;
            this.timer = setTimeout(() => this.commit(), HOLD_MS);
        },

        /**
         * Abort the press. Called on touchmove as well as touchend, so scrolling with a finger that
         * happens to start on a poster can never delete the title underneath it.
         */
        cancel() {
            clearTimeout(this.timer);
            this.holding = false;
        },

        commit() {
            this.holding = false;
            this.removing = true;
            this.fired = true;

            // Android only; iOS Safari has no Vibration API and simply won't have the method.
            navigator.vibrate?.(30);

            // Let the card animate out before telling the server. Calling $wire.remove() straight
            // away would have Livewire patch the node out of the DOM mid-animation, which reads as
            // the card glitching rather than leaving.
            setTimeout(() => this.$wire.remove(id), EXIT_MS);
        },

        /** Swallow the click the browser dispatches after a long press, which would otherwise navigate. */
        swallowClick(event) {
            if (!this.fired) return;

            event.preventDefault();
            event.stopPropagation();
            this.fired = false;
        },
    }));
});

/**
 * Alpine component powering the genre poster carousels on the frontpage.
 *
 * Scrolls the track left/right by roughly one viewport of cards, and exposes canScrollLeft /
 * canScrollRight so the arrow buttons can hide themselves at each end of the row. Alpine ships
 * with Livewire, so we just register the component on its `alpine:init` hook.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('carousel', () => ({
        canScrollLeft: false,
        canScrollRight: false,

        init() {
            this.$nextTick(() => this.update());
            window.addEventListener('resize', () => this.update());
        },

        update() {
            const el = this.$refs.track;
            if (!el) return;
            this.canScrollLeft = el.scrollLeft > 4;
            this.canScrollRight = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
        },

        scroll(direction) {
            const el = this.$refs.track;
            if (!el) return;
            el.scrollBy({ left: direction * el.clientWidth * 0.8, behavior: 'smooth' });
        },
    }));
});

/**
 * Alpine component powering the search page's command bar and filter rail.
 *
 * Two jobs, both of them things Livewire should not be doing:
 *
 * - Keyboard navigation of the suggestion list. Arrow keys and Enter have to feel instant, and a
 *   round-trip per keypress would not. The list itself is server-rendered, so this walks the DOM
 *   for `[data-option]` rather than holding its own copy of the suggestions — whatever Livewire
 *   just rendered is by definition the current list, including after a re-render mid-keystroke.
 * - Showing and hiding the filter rail on narrow screens, where it starts collapsed.
 *
 * The active option is marked with a `data-active` attribute rather than a class so the styling
 * stays in the template (`data-active:bg-white/10`) next to the rest of the row's appearance.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('searchSurface', () => ({
        /** The filter rail, collapsed by default below the desktop breakpoint. */
        filtersOpen: false,
        /** Whether the suggestion list is showing. It only renders at all once something is typed. */
        isOpen: true,
        /** Index into the rendered options, or -1 when the visitor hasn't arrowed into the list. */
        activeIndex: -1,

        open() {
            this.isOpen = true;
        },

        close() {
            this.isOpen = false;
            this.activeIndex = -1;
            this.mark();
        },

        /** The suggestion rows as currently rendered, in the order they appear. */
        options() {
            return this.$refs.list ? Array.from(this.$refs.list.querySelectorAll('[data-option]')) : [];
        },

        /**
         * Move the selection by one row, wrapping at both ends.
         *
         * Wrapping from -1 (nothing selected) upwards lands on the last row, which is what pressing
         * Up from the input is asking for.
         */
        move(step) {
            const options = this.options();
            if (options.length === 0) return;

            this.isOpen = true;

            const next = this.activeIndex + step;
            this.activeIndex = next < 0 ? options.length - 1 : next % options.length;

            this.mark();
            options[this.activeIndex].scrollIntoView({ block: 'nearest' });
        },

        /**
         * Activate the selected row — or, when nothing is selected, the first one.
         *
         * Every row adds a filter, so Enter without arrowing takes the best match TMDB returned,
         * which is what someone who typed a name and hit Enter is asking for.
         */
        choose() {
            const options = this.options();
            const target = options[this.activeIndex] ?? options[0];

            if (target) target.click();
        },

        /**
         * Reflect activeIndex onto the DOM, for both the styling and screen readers.
         *
         * `aria-selected` alone moves a highlight nobody is told about: a combobox announces the
         * arrowed-to row only if the *input* points at it by id, which is what
         * `aria-activedescendant` does. Focus stays in the input throughout, which is the whole
         * reason the pattern exists.
         */
        mark() {
            let activeId = null;

            this.options().forEach((option, index) => {
                const active = index === this.activeIndex;
                option.toggleAttribute('data-active', active);
                option.setAttribute('aria-selected', active ? 'true' : 'false');

                if (active) activeId = option.id;
            });

            const input = this.$refs.input;
            if (!input) return;

            if (activeId) {
                input.setAttribute('aria-activedescendant', activeId);
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        },
    }));
});
