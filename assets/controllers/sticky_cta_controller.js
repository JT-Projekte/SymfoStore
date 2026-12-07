import { Controller } from '@hotwired/stimulus';

/*
 * Mobile sticky add-to-cart bar: sets data-cta-visible on this element once the sentinel
 * after the buy box has scrolled above the viewport; the bar (inside the Live Component)
 * is shown via CSS, so re-renders of the component do not reset it. Hidden without JS.
 */
export default class extends Controller {
    static targets = ['anchor'];

    connect() {
        if (!this.hasAnchorTarget || !('IntersectionObserver' in window)) {
            return;
        }
        // The root reaches far below the viewport, so the only transition is the anchor crossing
        // the top edge – also when a jump (anchor link, fast fling) skips the viewport entirely.
        this.observer = new IntersectionObserver(([entry]) => {
            this.element.toggleAttribute('data-cta-visible', !entry.isIntersecting);
        }, { rootMargin: '0px 0px 100000px 0px' });
        this.observer.observe(this.anchorTarget);
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
