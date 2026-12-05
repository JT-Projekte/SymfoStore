import { Controller } from '@hotwired/stimulus';

/*
 * Checkout: recalculates shipping options and totals when the country, the shipping
 * address toggle or the shipping method changes by "clicking" the visible update button.
 * Without JavaScript the customer uses that button directly.
 */
export default class extends Controller {
    static targets = ['update', 'shippingFields'];

    connect() {
        this.toggleShipping();
    }

    refresh(event) {
        if (event.target.name && event.target.name.endsWith('[differentShippingAddress]')) {
            this.toggleShipping();
        }
        if (this.hasUpdateTarget) {
            this.element.requestSubmit(this.updateTarget);
        }
    }

    toggleShipping() {
        if (!this.hasShippingFieldsTarget) {
            return;
        }
        const checkbox = this.element.querySelector('input[name$="[differentShippingAddress]"]');
        this.shippingFieldsTarget.hidden = checkbox ? !checkbox.checked : true;
    }
}
