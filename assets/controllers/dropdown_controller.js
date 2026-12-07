import { Controller } from '@hotwired/stimulus';

/* <details> dropdown: closes on Escape and on clicks outside (works without JS as plain details). */
export default class extends Controller {
    connect() {
        this.onClick = (event) => {
            if (!this.element.contains(event.target)) {
                this.element.open = false;
            }
        };
        this.onKeydown = (event) => {
            if (event.key === 'Escape' && this.element.open) {
                this.element.open = false;
                this.element.querySelector('summary')?.focus();
            }
        };
        document.addEventListener('click', this.onClick);
        this.element.addEventListener('keydown', this.onKeydown);
    }

    disconnect() {
        document.removeEventListener('click', this.onClick);
        this.element.removeEventListener('keydown', this.onKeydown);
    }
}
