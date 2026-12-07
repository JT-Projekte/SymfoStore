import { Controller } from '@hotwired/stimulus';

/*
 * Adds data-scrolled to the sticky header once the page is scrolled (shadow via CSS).
 * Uses an IntersectionObserver on a 1px sentinel above the header – no scroll handler.
 */
export default class extends Controller {
    static targets = ['sentinel'];

    connect() {
        if (!this.hasSentinelTarget || !('IntersectionObserver' in window)) {
            return;
        }
        this.observer = new IntersectionObserver(([entry]) => {
            this.element.toggleAttribute('data-scrolled', !entry.isIntersecting);
        });
        this.observer.observe(this.sentinelTarget);
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
