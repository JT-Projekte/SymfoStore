import { Controller } from '@hotwired/stimulus';

/*
 * Cookie consent (TTDSG § 25 / GDPR): before consent only technically necessary cookies are set.
 * The decision is stored in the first-party cookie "symfostore_consent" for 12 months.
 * Merchant scripts check window.symfostoreConsent.has('statistics' | 'marketing') or listen
 * to the "symfostore:consent" event.
 */
const COOKIE = 'symfostore_consent';

function read() {
    const match = document.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
    if (!match) {
        return null;
    }
    try {
        return JSON.parse(decodeURIComponent(match[1]));
    } catch (e) {
        return null;
    }
}

export default class extends Controller {
    static targets = ['banner', 'statistics', 'marketing'];

    connect() {
        const consent = read();
        window.symfostoreConsent = { has: (category) => !!(read() || {})[category] };
        if (consent === null) {
            this.open();
        } else {
            this.apply(consent);
        }
    }

    open() {
        const consent = read() || {};
        if (this.hasStatisticsTarget) this.statisticsTarget.checked = !!consent.statistics;
        if (this.hasMarketingTarget) this.marketingTarget.checked = !!consent.marketing;
        this.bannerTarget.hidden = false;
        this.bannerTarget.querySelector('button')?.focus();
    }

    acceptAll() {
        this.save({ statistics: true, marketing: true });
    }

    necessaryOnly() {
        this.save({ statistics: false, marketing: false });
    }

    saveSelection() {
        this.save({
            statistics: this.hasStatisticsTarget && this.statisticsTarget.checked,
            marketing: this.hasMarketingTarget && this.marketingTarget.checked,
        });
    }

    save(choice) {
        const consent = { necessary: true, ...choice, v: 1, at: new Date().toISOString() };
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${COOKIE}=${encodeURIComponent(JSON.stringify(consent))}; Max-Age=31536000; Path=/; SameSite=Lax${secure}`;
        this.bannerTarget.hidden = true;
        this.apply(consent);
    }

    apply(consent) {
        document.dispatchEvent(new CustomEvent('symfostore:consent', { detail: consent }));
    }
}
