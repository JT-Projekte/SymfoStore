# 0002 – Money, tax rates and identifiers

Date: 2026-12-05 · Status: accepted

- `App\Shared\Domain\Money` wraps `brick/money`: integer minor units + ISO currency, immutable,
  rounding half-up only where unavoidable (tax split, percentages). It is a Doctrine embeddable
  (`*_amount`, `*_currency` columns). Floats are never used – form input goes through
  `MoneyInputType`, which parses decimal strings.
- Tax rates are stored as integer **basis points** (19 % = 1900). Prices are entered and stored
  **gross** (B2C default). Net and tax are derived with `grossToNet()` / `taxFromGross()` so that
  `net + tax == gross` holds to the cent.
- All entities use UUID v7 primary keys (`BINARY(16)`). Translation rows and a few internal tables
  (reset-password requests) use auto-increment ids because they are never exposed.
- Formatting for display uses brick's ICU formatter (locale aware).
