# Go-live checklist

Work through this list on a staging copy of the shop, then once more on the live system.
Items marked ⚖ are legal requirements in Germany – have legal texts reviewed by a lawyer or use a
legal text service (IT-Recht Kanzlei, Händlerbund, Trusted Shops).

## 1. Automated gate

```bash
# Real browser: cookie banner, footer links, product → cart → checkout → confirmation,
# no JavaScript errors, no CSP violations, labels/alt texts/h1/lang/skip link.
PANTHER_EXTERNAL_BASE_URI=https://staging.example.com vendor/bin/phpunit --group e2e

# Load: 100 browsing + 50 checking-out users, p95 thresholds (see k6/checkout.js).
k6 run -e BASE_URL=https://staging.example.com k6/checkout.js
```

The browser test places a real prepayment order; cancel it in the admin afterwards. Both checks
also run in GitHub Actions (CI „Docker stack smoke test“ and the manual „Load test“ workflow).

## 2. Configuration

- [ ] `APP_ENV=prod`, a random `APP_SECRET`, `DEFAULT_URI=https://<your-shop>` (used in mails and sitemaps)
- [ ] `MAILER_DSN` set; test mail received (register a test customer); SPF/DKIM/DMARC for the sender domain
- [ ] Payment providers in live mode, webhooks registered and „delivered“ in the provider dashboard
      (see [configuration](configuration.md)); `PAYMENT_TEST_GATEWAY=0`
- [ ] Cron job (or worker container) for background jobs running: an order confirmation arrives within a minute
- [ ] HTTPS certificate valid, http → https redirect works
- [ ] Daily [backup](backup.md) scheduled and **restored once** on another system; off-site copy configured
- [ ] Admin users: personal accounts only, demo accounts deleted, 2FA set up, `ADMIN_PATH` changed
- [ ] Demo data removed (or never loaded); test orders cancelled

## 3. Legal (⚖)

- [ ] Imprint: company, address, managing director, register, VAT ID, contact (Settings → company data)
- [ ] Terms, privacy policy, withdrawal policy and model withdrawal form adapted (Legal texts) – the
      starter texts are placeholders
- [ ] Withdrawal button „Vertrag widerrufen“ in the footer works for guests and customers (§ 356a BGB)
- [ ] Products excluded from withdrawal are marked (only statutory exceptions, § 312g BGB)
- [ ] Prices incl. VAT, shipping costs linked, base prices for goods sold by weight/volume (PAngV)
- [ ] Delivery times shown; shipping costs to all delivery countries configured
- [ ] Checkout button reads „Zahlungspflichtig bestellen“ with the order summary directly above it
- [ ] Order confirmation mail contains terms, withdrawal policy and model form (durable medium)
- [ ] Invoices: correct company data, sequential numbers, tax per rate; § 19 note in small-business mode
- [ ] Cookie banner: no optional cookies or third-party requests before consent (check the browser's
      network tab); any analytics/marketing script registered for its consent category
- [ ] Packaging registration (LUCID number) and, if applicable, WEEE/battery registration
- [ ] OS link (ODR platform) removed – it is obsolete since 20 July 2025 – and the consumer arbitration
      statement (§ 36 VSBG) present if you have more than 10 employees

## 4. Content and SEO

- [ ] Shop name, logo, contact e-mail, meta title templates (Settings → SEO)
- [ ] Every product: image with alt text, description, price, stock, tax class, weight for shipping
- [ ] `https://<your-shop>/robots.txt` allows crawling; sitemap submitted in Google Search Console
- [ ] Redirects from the old shop's URLs (SEO → Redirects); the 404 log is watched in the first weeks

## 5. Accessibility (WCAG 2.1 AA / BFSG)

Since 28 June 2025 the Barrierefreiheitsstärkungsgesetz applies to online shops (micro-enterprises
with < 10 employees and ≤ 2 M € turnover are exempt). The default theme is built for AA:

- skip link, landmarks, one `h1` per page, `lang` attribute, visible focus (`:focus-visible`)
- all form fields labelled, errors announced (`role="alert"`), cart updates in an `aria-live` region
- contrast ≥ 4.5:1 for text (muted text ≈ 7:1, accent ≈ 6:1 on white)
- checkout fully operable with the keyboard (native inputs, no custom widgets)

Check your own content: alt texts for product images, meaningful link texts, no text in images,
and test the checkout once with the keyboard only and with a screen reader (NVDA/VoiceOver).
Publish an accessibility statement (Legal texts → custom page) if the BFSG applies to you.

## 6. After go-live

- [ ] First real order end-to-end (payment, invoice mail, shipment, tracking mail)
- [ ] Error log watched (`var/log/prod.log` or `docker compose logs php`)
- [ ] Update policy: watch releases, update monthly – see [updating](updating.md)
