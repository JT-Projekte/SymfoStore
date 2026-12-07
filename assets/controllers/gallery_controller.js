import { Controller } from '@hotwired/stimulus';

/*
 * Product gallery: a horizontal scroll-snap track (swipe on touch). Thumbnails and dots
 * scroll to their slide; the active slide is tracked with an IntersectionObserver.
 * Without JavaScript the track scrolls natively and thumbnails link to the large image.
 */
export default class extends Controller {
    static targets = ['track', 'slide', 'thumb', 'dot'];

    connect() {
        if (!this.hasTrackTarget || !('IntersectionObserver' in window)) {
            return;
        }
        this.observer = new IntersectionObserver((entries) => {
            entries.filter((e) => e.isIntersecting).forEach((e) => this.mark(this.slideTargets.indexOf(e.target)));
        }, { root: this.trackTarget, threshold: 0.6 });
        this.slideTargets.forEach((s) => this.observer.observe(s));
    }

    disconnect() {
        this.observer?.disconnect();
    }

    show(event) {
        event.preventDefault();
        const index = Number(event.currentTarget.dataset.index);
        const slide = this.slideTargets[index];
        if (slide) {
            this.trackTarget.scrollTo({ left: slide.offsetLeft - this.trackTarget.offsetLeft, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            this.mark(index);
        }
    }

    mark(index) {
        [...this.thumbTargets, ...this.dotTargets].forEach((el) => {
            el.setAttribute('aria-current', Number(el.dataset.index) === index ? 'true' : 'false');
        });
    }
}
