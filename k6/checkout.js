/*
 * Load test: 50 concurrent customers browse and check out (prepayment).
 *
 *   k6 run -e BASE_URL=https://staging.example.com k6/checkout.js
 *
 * Run it against a staging copy with demo data (symfostore:demo:load) – it places real
 * orders and reserves stock. Thresholds fail the run when the shop gets too slow.
 */
import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { parseHTML } from 'k6/html';

const BASE_URL = (__ENV.BASE_URL || 'http://localhost:8000').replace(/\/$/, '');
const PRODUCTS = (__ENV.PRODUCTS || '/geschirr/keramikbecher,/taschen/canvas-tasche,/kerzen-duefte/duftkerze-zeder').split(',');

export const options = {
    scenarios: {
        browse: {
            executor: 'ramping-vus',
            exec: 'browse',
            startVUs: 0,
            stages: [{ duration: '30s', target: 100 }, { duration: '2m', target: 100 }, { duration: '20s', target: 0 }],
        },
        checkout: {
            executor: 'constant-vus',
            exec: 'checkout',
            vus: 50,
            duration: '2m30s',
            startTime: '10s',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        'http_req_duration{type:page}': ['p(95)<800'],
        'http_req_duration{type:checkout}': ['p(95)<1500'],
        checks: ['rate>0.99'],
    },
};

const page = (url, params = {}) => http.get(BASE_URL + url, { tags: { type: 'page' }, ...params });

export function browse() {
    group('browse', () => {
        check(page('/'), { 'home 200': (r) => r.status === 200 });
        const product = PRODUCTS[Math.floor(Math.random() * PRODUCTS.length)];
        check(page(product.split('/').slice(0, 2).join('/')), { 'category 200': (r) => r.status === 200 });
        check(page(product), { 'product 200': (r) => r.status === 200 });
        check(page('/suche?q=shirt'), { 'search 200': (r) => r.status === 200 });
    });
    sleep(1 + Math.random() * 2);
}

export function checkout() {
    const jar = http.cookieJar();
    jar.clear(BASE_URL);
    const origin = { headers: { Origin: BASE_URL } };

    group('checkout', () => {
        const product = PRODUCTS[Math.floor(Math.random() * PRODUCTS.length)];
        const productPage = page(product);
        const variant = productPage.html().find('form[action$="/warenkorb/hinzufuegen"] input[name="variant"]').attr('value');
        if (!check(variant, { 'variant found': (v) => !!v })) {
            return;
        }

        const added = http.post(BASE_URL + '/warenkorb/hinzufuegen', { variant, quantity: '1', _token: 'csrf-token' }, { ...origin, redirects: 0, tags: { type: 'checkout' } });
        check(added, { 'added to cart': (r) => r.status === 302 || r.status === 303 });

        const form = http.get(BASE_URL + '/kasse', { tags: { type: 'checkout' } });
        if (!check(form, { 'checkout 200': (r) => r.status === 200 })) {
            return;
        }
        const fields = formFields(form.body, 'form[name="checkout"]');
        Object.assign(fields, {
            'checkout[email]': `k6-${__VU}-${__ITER}@example.com`,
            'checkout[billingAddress][firstName]': 'Last',
            'checkout[billingAddress][lastName]': 'Test',
            'checkout[billingAddress][street]': 'Teststraße 1',
            'checkout[billingAddress][postalCode]': '10115',
            'checkout[billingAddress][city]': 'Berlin',
            'checkout[billingAddress][countryCode]': 'DE',
            'checkout[paymentMethod]': 'prepayment',
            'checkout[acceptTerms]': '1',
            'checkout[place]': '',
        });

        const placed = http.post(BASE_URL + '/kasse', fields, { ...origin, redirects: 0, tags: { type: 'checkout' } });
        check(placed, {
            'order placed': (r) => (r.status === 302 || r.status === 303) && /bestellung|order/.test(r.headers.Location || ''),
        });
    });
    sleep(1);
}

/** Current values of all fields of a form (checked radios/checkboxes only). */
function formFields(body, selector) {
    const values = {};
    const form = parseHTML(body).find(selector);
    form.find('input, select, textarea').each((_, el) => {
        const name = el.attributes().name?.value;
        if (!name) {
            return;
        }
        const type = (el.attributes().type?.value || '').toLowerCase();
        if ((type === 'radio' || type === 'checkbox') && !el.attributes().checked) {
            return;
        }
        if (type === 'submit') {
            return;
        }
        if (el.nodeName() === 'select') {
            const selected = el.querySelector('option[selected]') || el.querySelector('option');
            values[name] = selected ? (selected.attributes().value?.value ?? '') : '';
            return;
        }
        values[name] = el.attributes().value?.value ?? el.textContent() ?? '';
    });
    return values;
}
