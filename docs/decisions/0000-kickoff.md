# 0000 – Kickoff answers

Date: 2026-12-05 · Status: accepted

Answers to the kickoff questions of the master prompt (section 0). Defaults were accepted unless noted.

| # | Question | Answer |
|---|----------|--------|
| 1 | Scope of this run | Phases 1–4 (everything except "Later") |
| 2 | License | MIT |
| 3 | Product types | Physical **and** digital |
| 4 | Payment providers | Stripe + PayPal + prepayment (bank transfer) |
| 5 | Languages | de + en from the start, fr in phase 4 |
| 6 | Small-business mode (§ 19 UStG) as installer default | Off (regular VAT), switchable in settings |
| 7 | Product URL scheme | **Changed:** `/{category}/{product}` (main category in the path, one canonical URL per product, other paths 301-redirect) |
| 8 | Theme | Neutral minimal, one accent colour, Inter, re-brandable via Tailwind tokens |
| 9 | Demo data | Small general store: clothing variants, home goods, delicatessen, digital downloads |
| 10 | Git workflow | One branch per phase, small Conventional Commits, merge into `main` when green, push to `origin` |
| 11 | PHP target | 8.3 minimum, CI tests 8.3 and 8.4 |
| 12 | Anything else | **Local development runs with the Symfony CLI and a local database instead of Docker.** The full Docker setup is still delivered and tested in CI. |

Before the run the GitHub repository was reset to a single empty commit at the user's request
(an earlier, unrelated prototype was removed).
