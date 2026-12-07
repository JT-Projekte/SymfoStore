import { Controller } from '@hotwired/stimulus';

/*
 * Quantity stepper: − / number input / +. The buttons are only shown with JavaScript
 * (`.js` class on <html>), the number input alone keeps working.
 */
export default class extends Controller {
    static targets = ['input'];

    decrement() {
        this.step(-1);
    }

    increment() {
        this.step(1);
    }

    step(delta) {
        const input = this.inputTarget;
        const min = input.min === '' ? 1 : Number(input.min);
        const max = input.max === '' ? Infinity : Number(input.max);
        const value = Math.min(max, Math.max(min, (Number(input.value) || 0) + delta));
        if (String(value) !== input.value) {
            input.value = String(value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
}
