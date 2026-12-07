import { Controller } from '@hotwired/stimulus';

/* Dismissible notification (e.g. "added to cart"); disappears after a while. */
export default class extends Controller {
    static values = { timeout: { type: Number, default: 8000 } };

    connect() {
        this.timer = setTimeout(() => this.dismiss(), this.timeoutValue);
        this.element.querySelector('a, button')?.focus({ preventScroll: true });
    }

    disconnect() {
        clearTimeout(this.timer);
    }

    dismiss() {
        this.element.remove();
    }
}
