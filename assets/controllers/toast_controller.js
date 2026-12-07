import { Controller } from '@hotwired/stimulus';

/*
 * Dismissible notification (e.g. "added to cart"). It does not take focus: the message is
 * announced by the status region next to the triggering control. Disappears after a while;
 * the timer pauses while the pointer or focus is inside.
 */
export default class extends Controller {
    static values = { timeout: { type: Number, default: 6000 } };

    connect() {
        this.start();
        this.onKey = (event) => event.key === 'Escape' && this.dismiss();
        document.addEventListener('keydown', this.onKey);
    }

    disconnect() {
        this.stop();
        document.removeEventListener('keydown', this.onKey);
    }

    start() {
        this.stop();
        this.timer = setTimeout(() => this.dismiss(), this.timeoutValue);
    }

    stop() {
        clearTimeout(this.timer);
    }

    dismiss() {
        this.element.remove();
    }
}
