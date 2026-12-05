import { Controller } from '@hotwired/stimulus';

/*
 * Submits the surrounding form when a field changes (filters, sorting).
 * The form keeps a regular submit button, so everything works without JavaScript.
 */
export default class extends Controller {
    submit() {
        this.element.requestSubmit();
    }
}
