import { Controller } from '@hotwired/stimulus';

/*
 * Off-canvas drawer / bottom sheet (mobile menu, filters).
 *
 * Markup: a trigger <a href="#panel-id" data-action="drawer#open"> and a
 * <div id="panel-id" class="drawer" data-drawer-target="panel"> containing elements with
 * data-action="drawer#close". Without JavaScript the drawer opens via :target and closes
 * with a link to "#". With JavaScript it traps focus, closes on Escape and backdrop click,
 * locks body scroll and returns focus to the trigger.
 */
export default class extends Controller {
    static targets = ['panel', 'trigger'];

    connect() {
        this.onKeydown = this.onKeydown.bind(this);
    }

    disconnect() {
        if (this.isOpen) {
            this.close();
        }
    }

    open(event) {
        event?.preventDefault();
        this.lastTrigger = event?.currentTarget ?? document.activeElement;
        this.panelTarget.setAttribute('data-open', '');
        // Dialog semantics only while open (the filter panel is a plain sidebar on desktop).
        if (!this.panelTarget.hasAttribute('role')) {
            this.panelTarget.setAttribute('role', 'dialog');
            this.panelTarget.setAttribute('aria-modal', 'true');
            this.panelTarget.dataset.drawerDynamicRole = '';
        }
        this.triggerTargets.forEach((t) => t.setAttribute('aria-expanded', 'true'));
        document.documentElement.setAttribute('data-scroll-locked', '');
        document.addEventListener('keydown', this.onKeydown);
        const focusable = this.focusables();
        (this.panelTarget.querySelector('[autofocus]') ?? focusable[0])?.focus();
    }

    close(event) {
        event?.preventDefault();
        if (!this.isOpen) {
            return;
        }
        this.panelTarget.removeAttribute('data-open');
        if ('drawerDynamicRole' in this.panelTarget.dataset) {
            this.panelTarget.removeAttribute('role');
            this.panelTarget.removeAttribute('aria-modal');
            delete this.panelTarget.dataset.drawerDynamicRole;
        }
        this.triggerTargets.forEach((t) => t.setAttribute('aria-expanded', 'false'));
        document.documentElement.removeAttribute('data-scroll-locked');
        document.removeEventListener('keydown', this.onKeydown);
        if (window.location.hash === `#${this.panelTarget.id}`) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
        this.lastTrigger?.focus();
    }

    get isOpen() {
        return this.panelTarget.hasAttribute('data-open');
    }

    onKeydown(event) {
        if (event.key === 'Escape') {
            this.close();
            return;
        }
        if (event.key !== 'Tab') {
            return;
        }
        const focusable = this.focusables();
        if (focusable.length === 0) {
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    focusables() {
        return [...this.panelTarget.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, summary, [tabindex]:not([tabindex="-1"])')]
            .filter((el) => el.offsetParent !== null || el === document.activeElement);
    }
}
