import { Controller } from '@hotwired/stimulus';

/*
 * Horizontally scrolling navigation (account tabs on mobile): brings the current item
 * (aria-current) into view without moving the page vertically.
 */
export default class extends Controller {
    connect() {
        const current = this.element.querySelector('[aria-current]');
        if (current && this.element.scrollWidth > this.element.clientWidth) {
            this.element.scrollLeft = current.offsetLeft - (this.element.clientWidth - current.offsetWidth) / 2;
        }
    }
}
