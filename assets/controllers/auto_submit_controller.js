import { Controller } from '@hotwired/stimulus';

/*
 * Submits the surrounding form when a field changes (filters, sorting, cart quantity).
 * The form keeps a regular submit button, so everything works without JavaScript.
 * With data-auto-submit-desktop-only-value="true" it only auto-submits from 1024 px
 * (the mobile filter sheet submits with its "show results" button instead).
 */
export default class extends Controller {
    static values = { desktopOnly: Boolean };

    submit() {
        if (this.desktopOnlyValue && !window.matchMedia('(min-width: 1024px)').matches) {
            return;
        }
        this.element.requestSubmit();
    }
}
