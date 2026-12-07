# 0014 – Storefront redesign and responsiveness

Date: 2026-12-07 · Status: accepted

Scope: storefront templates, `base.html.twig`, the storefront form theme, `assets/styles/app.css`,
storefront Stimulus controllers and translations. Admin, e-mails, PDFs and the installer are
unchanged; the maintenance page adopts the tokens.

- **Tokens first.** All colours, radii, shadows, fluid type sizes, section spacing and motion are
  Tailwind v4 `@theme` tokens; components are `@utility` classes built from them. Re-branding
  touches only the accent scale and `--font-sans` – either update-safe by redefining the CSS
  variables in an own stylesheet or by editing `@theme` (docs/theming.md). No dark mode.
- **No new libraries, no Node build.** Drawer, tabs, gallery, quantity stepper, toast, sticky
  header and sticky add-to-cart are small Stimulus controllers (AssetMapper/importmap). Class
  names stay literal in templates (variant maps instead of string concatenation) so the Tailwind
  scanner finds them.
- **Progressive enhancement.** Drawers (mobile menu, filter sheet) open via `:target` without
  JavaScript; the controller adds focus trap, Esc, scroll lock and focus return. Accordions are
  `<details>`, turned into ARIA tabs from 1024 px. The gallery is a native scroll-snap track with
  anchor links. Quantity buttons are reserved (`invisible`) and only shown with the `.js` class on
  `<html>`, so there is no layout shift. Auto-submit forms keep a submit button.
- **Cache safety.** Header and footer read no user state; the account icon only checks login when a
  session cookie exists, the mini cart stays a lazy Turbo frame. Catalog pages remain public
  (existing regression test).
- **Header.** Sticky; on phones only the search row stays visible (`sticky -top-14`), no
  `backdrop-filter` (it would become the containing block of the fixed drawer). Desktop categories
  wrap instead of scrolling (no clipped sub-menus) and open on hover and on click/keyboard.
- **Product listing.** `ProductCard` gained `lowestPrice` (§ 11 PAngV, shown wherever a compare-at
  price is shown) and `isNew` (created in the last 30 days) – the only backend additions,
  read-only, covered by the existing listing tests. The home page removes featured products from
  „Neu im Shop“.
- **Product page.** Two columns from 768 px, sticky buy box, variant pills and colour swatches
  (`has-[:checked]` styling, focus ring on the label), mobile sticky add-to-cart bar outside the
  Live Component (`form="add-to-cart-form"`; visibility via a data attribute on the page wrapper so
  component re-renders do not reset it). The lowest price is converted with `display_price` like
  the compare-at price (net mode for B2B groups).
- **Add to cart.** The status line next to the button stays the screen-reader announcement and the
  E2E anchor; a toast (Turbo Stream into `#toasts`) is the visual confirmation and does not steal
  focus. Cart quantity changes are debounced (600 ms) before auto-submit.
- **Checkout (§ 312j BGB).** One-page checkout with jump-link steps and choice cards. Phones get a
  collapsible overview at the top, but the complete review (lines, totals, terms, digital consent)
  stays open directly above the unchanged button „Zahlungspflichtig bestellen“, with the legal
  links right below it. Form field names, routes and controller behaviour are unchanged.
- **Cookie consent.** Bottom sheet on phones; „Nur notwendige“ and „Alle akzeptieren“ have identical
  styling and size (no nudging).
- **Accessibility.** 44 px targets for controls, labels for every field, one `h1` per page, links in
  running text underlined, `aria-current` in navigation and steps, `aria-live` for cart status.
- **Performance.** Inter is shipped as a Latin subset (352 KB → 79 KB) and preloaded; hero and
  gallery images have width/height and `fetchpriority`; CLS is 0 on all measured pages.
  Lighthouse mobile on a production build with gzip (as Caddy serves it): Performance 90–96,
  Accessibility 100, Best Practices 100, SEO 100 on indexable pages (noindex pages such as cart,
  search and login score lower by design). Without compression (`php -S`) Performance drops to
  ≈ 65–75 – production must compress (`encode zstd gzip` in the shipped Caddyfile).
- **SEO.** Titles, canonicals, meta descriptions, JSON-LD and Open Graph blocks are unchanged.
  hreflang alternates are now absolute URLs; legal pages got a meta description from their text.
- **Tests.** `tests/E2E/ResponsiveTest.php` (group `e2e`, against a running shop): eight key pages at
  375/768/1280 px without horizontal scrolling and with one `h1`, full-page screenshots in
  `var/screenshots/`; mobile menu and filter sheet opened and closed with the keyboard.
- **Deferred.** Dark mode; a low-stock badge on product cards (the listing query only knows in/out of stock – the product page shows „Nur noch X Stück“); a product quick view; image zoom/lightbox on the product page; skeleton
  states for Live Component loading beyond the opacity fade.
