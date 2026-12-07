import { Controller } from '@hotwired/stimulus';

/*
 * Accordions (<details data-tabs-target="panel">) on small screens become tabs from
 * 1024 px. All content stays in the DOM (crawlable, works without JavaScript).
 */
export default class extends Controller {
    static targets = ['panel', 'list'];

    connect() {
        this.query = window.matchMedia('(min-width: 1024px)');
        this.onChange = () => this.apply();
        this.query.addEventListener('change', this.onChange);
        this.apply();
    }

    disconnect() {
        this.query.removeEventListener('change', this.onChange);
        this.teardown();
    }

    apply() {
        if (this.query.matches) {
            this.setup();
        } else {
            this.teardown();
        }
    }

    setup() {
        if (this.hasListTarget || this.panelTargets.length < 2) {
            return;
        }
        const list = document.createElement('div');
        list.setAttribute('role', 'tablist');
        list.dataset.tabsTarget = 'list';
        list.className = 'flex gap-1 overflow-x-auto border-b border-line no-scrollbar';
        this.panelTargets.forEach((panel, index) => {
            const summary = panel.querySelector('summary');
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.id = `${panel.id}-tab`;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panel.id);
            tab.className = 'min-h-12 shrink-0 border-b-2 border-transparent px-4 text-sm font-semibold text-muted hover:text-ink aria-selected:border-accent-600 aria-selected:text-ink';
            tab.textContent = summary.textContent.trim();
            tab.addEventListener('click', () => this.select(index));
            tab.addEventListener('keydown', (event) => this.keydown(event, index));
            list.appendChild(tab);
            panel.open = true;
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            summary.hidden = true;
        });
        this.element.prepend(list);
        this.select(0, false);
    }

    teardown() {
        if (!this.hasListTarget) {
            return;
        }
        this.listTarget.remove();
        this.panelTargets.forEach((panel) => {
            panel.hidden = false;
            panel.removeAttribute('role');
            panel.removeAttribute('aria-labelledby');
            panel.querySelector('summary').hidden = false;
        });
    }

    select(index, focus = true) {
        const tabs = [...this.listTarget.children];
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', i === index ? 'true' : 'false');
            tab.tabIndex = i === index ? 0 : -1;
            this.panelTargets[i].hidden = i !== index;
        });
        if (focus) {
            tabs[index].focus();
        }
    }

    keydown(event, index) {
        const count = this.panelTargets.length;
        const next = { ArrowRight: (index + 1) % count, ArrowLeft: (index - 1 + count) % count, Home: 0, End: count - 1 }[event.key];
        if (next !== undefined) {
            event.preventDefault();
            this.select(next);
        }
    }
}
