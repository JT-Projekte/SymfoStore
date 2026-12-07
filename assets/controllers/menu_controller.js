import { Controller } from '@hotwired/stimulus';

/*
 * Desktop category menu: sub-menus open on hover (CSS) and on click/keyboard via the
 * toggle button. Escape closes and returns focus; clicking outside closes all.
 */
export default class extends Controller {
    static targets = ['toggle'];

    connect() {
        this.onDocumentClick = (event) => {
            if (!this.element.contains(event.target)) {
                this.closeAll();
            }
        };
        document.addEventListener('click', this.onDocumentClick);
    }

    disconnect() {
        document.removeEventListener('click', this.onDocumentClick);
    }

    toggle(event) {
        const button = event.currentTarget;
        const open = button.getAttribute('aria-expanded') !== 'true';
        this.closeAll();
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            document.getElementById(button.getAttribute('aria-controls'))?.querySelector('a')?.focus();
        }
    }

    keydown(event) {
        if (event.key === 'Escape') {
            const open = this.toggleTargets.find((t) => t.getAttribute('aria-expanded') === 'true');
            this.closeAll();
            open?.focus();
        }
    }

    closeAll() {
        this.toggleTargets.forEach((t) => t.setAttribute('aria-expanded', 'false'));
    }
}
