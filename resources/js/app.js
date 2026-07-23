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
