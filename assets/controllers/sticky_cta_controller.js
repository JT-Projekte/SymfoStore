import { Controller } from '@hotwired/stimulus';

/*
 * Mobile sticky add-to-cart bar: shown once the main add-to-cart button has scrolled out
 * of view (above the viewport). Hidden without JavaScript.
 */
export default class extends Controller {
    static targets = ['anchor', 'bar'];

    connect() {
        if (!this.hasAnchorTarget || !this.hasBarTarget || !('IntersectionObserver' in window)) {
            return;
        }
        this.observer = new IntersectionObserver(([entry]) => {
            const scrolledPast = !entry.isIntersecting && entry.boundingClientRect.top < 0;
            this.barTarget.hidden = !scrolledPast;
        });
        this.observer.observe(this.anchorTarget);
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
