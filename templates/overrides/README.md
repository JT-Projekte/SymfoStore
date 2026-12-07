# Template overrides

Place a file here with the same relative path as a core template in `templates/`
(e.g. `templates/overrides/storefront/_footer.html.twig`) to override it.
This directory is never touched by updates. See `docs/extending.md`.

Usually an override extends the core template and replaces a single block:

```twig
{% extends '@core/storefront/_footer.html.twig' %}

{% block footer_legal_links %}{{ parent() }}<li><a href="/faq">FAQ</a></li>{% endblock %}
```

Colours and font: see `docs/theming.md` (no template override needed).

## Storefront blocks

| Template | Blocks |
|---|---|
| `base.html.twig` | `title`, `meta`, `meta_description`, `canonical`, `og_type`, `og_image`, `structured_data`, `preload`, `stylesheets`, `javascripts`, `importmap`, `head_extra`, `header`, `body`, `footer`, `cookie_consent` |
| `storefront/_header.html.twig` | `header_main`, `header_logo`, `header_search`, `header_service`, `header_cart`, `header_search_mobile`, `header_categories`, `header_drawer` |
| `storefront/_footer.html.twig` | `footer_about`, `footer_service`, `footer_legal`, `footer_legal_links`, `footer_newsletter`, `footer_bottom` |
| `storefront/home.html.twig` | `home_hero`, `home_usps`, `home_categories`, `home_featured`, `home_newest` |
| `storefront/_product_card.html.twig` | `card_media`, `card_badges`, `card_body`, `card_price` |
| `storefront/catalog/category.html.twig` | `category_header` |
| `storefront/catalog/_filters.html.twig` | `filter_groups` |
| `storefront/catalog/product.html.twig` | `product_gallery`, `product_buybox`, `product_details`, `product_reviews`, `product_related` |
| `components/Catalog/ProductBuyBox.html.twig` | `price_block`, `price_notes`, `options`, `add_to_cart`, `sticky_cta` |
| `storefront/cart/show.html.twig` | `cart_empty`, `cart_items`, `cart_coupon`, `cart_summary` |
| `storefront/checkout/checkout.html.twig` | `checkout_steps`, `checkout_mobile_summary`, `checkout_address`, `checkout_shipping`, `checkout_payment`, `checkout_review` |
| `storefront/customer/_auth_layout.html.twig` | `heading`, `intro`, `content`, `after_card` |
| `storefront/customer/account/_layout.html.twig` | `heading`, `account_nav`, `content` |
| `storefront/customer/account/overview.html.twig` | `account_overview_extra` |
| `storefront/customer/account/order.html.twig` | `order_actions` |
| `storefront/content/legal.html.twig` | `payment_methods` |

Legal requirement: `checkout_review` contains the complete order summary and the button
„Zahlungspflichtig bestellen“ (§ 312j BGB). Keep both, unchanged and directly together, when you
override it.
