# Theming the storefront

The storefront is styled with Tailwind CSS v4 (no Node build: `symfonycasts/tailwind-bundle`).
All visual decisions live as **design tokens** in the `@theme` block of
[`assets/styles/app.css`](../assets/styles/app.css); components are `@utility` classes built only
from those tokens. Admin, e-mails, PDFs and the installer are styled separately and are not affected.

## Re-branding in two variables

A shop is re-branded with the **accent scale** and the **font**. Everything else (buttons, links,
focus rings, selected variant pills, active filters, badges, step indicator …) derives from them.

| Token | Used for |
|---|---|
| `--color-accent-50` … `--color-accent-200` | Tinted backgrounds: selected choice cards, active nav item, focus halo |
| `--color-accent-500` … `--color-accent-600` | Primary buttons, swatch rings, active tabs, cart badge |
| `--color-accent-700` … `--color-accent-900` | Links, hover states, text on tinted backgrounds |
| `--font-sans` | All storefront text |

Contrast rules to keep when choosing your own scale (WCAG 2.1 AA):

- white text on `accent-600` ≥ 4.5 : 1 (primary buttons),
- `accent-700` on white ≥ 4.5 : 1 (links),
- `accent-600` on white ≥ 3 : 1 (focus rings, selected borders).

The default scale is `oklch(L C 255)`. Changing the hue (last number) and, if needed, the chroma
keeps the lightness steps and therefore the contrast. Check with a contrast checker anyway.

### Option A – update-safe, no build (recommended)

Tailwind v4 emits the tokens as CSS custom properties on `:root` and every utility reads them via
`var(…)`. Redefine them in a small stylesheet that is loaded after the shop's CSS:

1. `public/brand.css` (served as a static file):

   ```css
   :root {
       --color-accent-50:  oklch(0.97 0.02 150);
       --color-accent-100: oklch(0.93 0.04 150);
       --color-accent-200: oklch(0.87 0.08 150);
       --color-accent-300: oklch(0.78 0.12 150);
       --color-accent-400: oklch(0.68 0.14 150);
       --color-accent-500: oklch(0.58 0.15 150);
       --color-accent-600: oklch(0.50 0.15 150);
       --color-accent-700: oklch(0.43 0.13 150);
       --color-accent-800: oklch(0.37 0.11 150);
       --color-accent-900: oklch(0.30 0.09 150);
       /* --font-sans: "Your Font", ui-sans-serif, system-ui, sans-serif; */
   }
   ```

2. `templates/overrides/base.html.twig`:

   ```twig
   {% extends '@core/base.html.twig' %}
   {% block stylesheets %}{{ parent() }}<link rel="stylesheet" href="/brand.css">{% endblock %}
   ```

Both files are outside the core and survive updates.

### Option B – edit the tokens

Change the values in the `@theme` block of `assets/styles/app.css` and rebuild:

```bash
php bin/console tailwind:build --minify
php bin/console asset-map:compile   # production
```

This also changes unused shades and the admin preview, but the file is part of the core and has to
be merged on updates.

## Fonts

The shop ships **Inter** (SIL Open Font License, `assets/fonts/LICENSE-Inter.txt`) as a variable
font **subset to Latin** (Basic Latin, Latin-1, Latin Extended-A, general punctuation, €): 79 KB
instead of 352 KB, preloaded with `font-display: swap`. Characters outside the subset fall back to
the system font. To use another font, add its `woff2` to `assets/fonts/`, declare an `@font-face`
(your own CSS for option A, `app.css` for option B), set `--font-sans` and override the `preload`
link in `base.html.twig`. Subset a font for German and English like this (Python `fonttools` and
`brotli`):

```bash
python -m fontTools.subset MyFont.woff2 --flavor=woff2 --layout-features+=tnum,case \
  --unicodes="U+0000-00FF,U+0100-017F,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2190-2193,U+2212,U+2215,U+FEFF,U+FFFD" \
  --output-file=assets/fonts/MyFont-latin.woff2
```

## All tokens

| Group | Tokens |
|---|---|
| Accent | `--color-accent-50` … `--color-accent-900` |
| Neutrals | `--color-ink` (text), `--color-muted` (secondary text, ≈ 7 : 1), `--color-line` (dividers), `--color-line-strong` (input borders, ≥ 3 : 1), `--color-surface`, `--color-surface-2` |
| Semantic | `--color-sale`, `--color-success`, `--color-warning`, `--color-info`, each with a `-50` background |
| Radius | `--radius-control` (inputs, buttons), `--radius-card`, `--radius-pill` |
| Shadow | `--shadow-soft`, `--shadow-raised` (sticky header, hover), `--shadow-overlay` (drawers, toasts) |
| Type | `--text-display`, `--text-h1` … `--text-h4` (fluid with `clamp()`), `--text-caption` |
| Spacing | `--spacing-section` (fluid vertical rhythm between page sections) |
| Motion | `--ease-out-soft`, `--animate-sheet-up`, `--animate-slide-in-left`, `--animate-toast-in` |

Headings use `text-wrap: balance`, paragraphs `text-wrap: pretty`. All motion is switched off with
`prefers-reduced-motion: reduce`. There is no dark mode.

## Components

Defined as `@utility` in `app.css`, usable in any template (and combinable with Tailwind utilities):

| Area | Classes |
|---|---|
| Layout | `container-shop`, `section-gap`, `text-measure`, `no-scrollbar` |
| Type | `heading-display`, `heading-1` … `heading-3`, `eyebrow`, `prose-shop` |
| Buttons | `btn` + `btn-primary` / `btn-secondary` / `btn-ghost` / `btn-icon`, sizes `btn-sm`, `btn-lg`, `btn-block` (default height 44 px) |
| Forms | `form-input`, `form-select`, `form-check`, `form-label`, `form-help`, `form-error`, `choice-card` |
| Surfaces | `card`, `card-muted`, `empty-state`, `skeleton` |
| Status | `badge-sale`, `badge-new`, `badge-low`, `badge-neutral`, `alert-success` / `-error` / `-warning` / `-info`, `chip` |
| Overlays | `drawer`, `drawer-backdrop`, `drawer-panel-left`, `drawer-panel-bottom` |
| Disclosure | `accordion` (on `<details>`; the `tabs` controller turns a group into tabs from 1024 px) |
| Tables | `table-stack` (rows become stacked label/value pairs below 640 px; label from `td[data-label]`) |

Twig macros in `templates/storefront/_macros.html.twig`: `image`, `price` (sale price, „statt“,
30-day lowest price), `badge`, `quantity` (stepper), `stock`, `icon`.

Stimulus controllers (`assets/controllers/`): `drawer` (focus trap, Esc, scroll lock, works
without JS via `:target`), `menu`, `dropdown`, `tabs`, `gallery`, `quantity`, `sticky-header`,
`sticky-cta`, `toast`, `auto-submit`, `scroll-active`.

## Breakpoints

Tailwind defaults: `sm` 640 px, `md` 768 px, `lg` 1024 px, `xl` 1280 px, `2xl` 1536 px. Phones get
the drawer menu, filter bottom sheet, sticky add-to-cart bar and checkout bottom summary; desktop
layouts start at `lg`. The storefront is checked from 320 px to 1536 px
(`tests/E2E/ResponsiveTest.php`).
