# 0011 – Cart, checkout and invoices

Date: 2026-12-05 · Status: accepted

- **Cart** identity: the customer for logged-in users, otherwise a random token in an HttpOnly,
  SameSite=Lax cookie (technically necessary, no consent needed). The guest cart is merged into the
  customer cart on login. The header mini-cart is a lazily loaded Turbo frame so catalog pages stay
  cacheable. Add-to-cart uses stateless CSRF tokens for the same reason.
- **One-page checkout** with server-side recalculation on every step and again on submission
  (`PlaceOrder`): prices, taxes, stock, coupon, shipping and payment method. The button reads exactly
  „Zahlungspflichtig bestellen“ with the full summary directly above it (§ 312j BGB).
- **Taxes**: prices are gross. The coupon discount is allocated to lines by gross amount; shipping is
  taxed proportionally to the goods per tax rate. Tax per rate is derived from the gross per rate.
  Allocation uses the largest-remainder method so no cent is lost.
- **Numbers** (order, invoice `RE-{Y}-00001`, credit note `GS-{Y}-00001`) are drawn from row-locked
  `number_sequence` rows inside the document transaction – gapless and unique.
- **Invoices/credit notes** are immutable: a JSON snapshot of all § 14 UStG fields is stored and
  rendered to PDF (dompdf behind `PdfRendererInterface`) in the private storage. Corrections are
  credit notes. Small-business mode prints the § 19 UStG note and no VAT.
- **Legal texts** are versioned and immutable; each order stores the accepted versions
  (`terms:de:3`, …) and the timestamp of the digital-content consent.
