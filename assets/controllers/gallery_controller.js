import { Controller } from '@hotwired/stimulus';

/* Product gallery: thumbnails switch the main image. */
export default class extends Controller {
    static targets = ['main', 'thumb'];

    show(event) {
        event.preventDefault();
        const thumb = event.currentTarget;
        this.mainTarget.src = thumb.dataset.src;
        this.mainTarget.srcset = thumb.dataset.srcset;
        this.mainTarget.alt = thumb.dataset.alt;
        this.thumbTargets.forEach((t) => t.setAttribute('aria-current', t === thumb ? 'true' : 'false'));
    }
}
