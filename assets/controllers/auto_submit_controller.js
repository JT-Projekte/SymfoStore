import { Controller } from '@hotwired/stimulus';

/*
 * Submits the surrounding form when a field changes (filters, sorting, cart quantity).
 * The form keeps a regular submit button, so everything works without JavaScript.
 * With data-auto-submit-desktop-only-value="true" it only auto-submits from 1024 px
 * (the mobile filter sheet submits with its "show results" button instead).
 * data-auto-submit-delay-value (ms) debounces rapid changes, e.g. quantity stepper clicks.
 */
export default class extends Controller {
    static values = { desktopOnly: Boolean, delay: { type: Number, default: 0 } };

    disconnect() {
        clearTimeout(this.timer);
    }

    submit() {
        if (this.desktopOnlyValue && !window.matchMedia('(min-width: 1024px)').matches) {
            return;
        }
        clearTimeout(this.timer);
        if (this.delayValue > 0) {
            this.timer = setTimeout(() => this.element.requestSubmit(), this.delayValue);
        } else {
            this.element.requestSubmit();
        }
    }
}
