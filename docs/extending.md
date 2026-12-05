# Extending SymfoStore

The core is never edited by a merchant. Customizations live in two places that updates never touch:

## Template overrides – `templates/overrides/`

Copy a core template to the same relative path below `templates/overrides/` and change it, e.g.
`templates/overrides/storefront/_footer.html.twig`. Every core template uses Twig blocks, so an
override usually only extends the original and replaces one block:

```twig
{% extends '@core/storefront/_footer.html.twig' %}

{% block footer_legal_links %}…{% endblock %}
```

Re-branding: override the Tailwind tokens (`--color-accent-*`, `--font-sans`) from
`assets/styles/app.css` in your own CSS.

## Custom bundles and services – `custom/`

- `custom/bundles.php` returns additional bundles: `[Acme\ShopBundle\AcmeShopBundle::class => ['all' => true]]`.
- `custom/config/packages/*.yaml`, `custom/config/services.yaml` and `custom/config/routes/*.yaml`
  are loaded automatically.
- Classes in the `Custom\` namespace are autoloaded from `custom/`.

## Extension points

| Event / hook | When |
|---|---|
| Domain events (`App\*\Domain\Event\*`) | After the change was flushed, e.g. `CustomerRegistered`, `MediaUploaded`, `StockLow` |
| `App\Customer\UI\Storefront\AccountNavigationEvent` | Add entries to the customer account menu |
| `App\Catalog\Application\Search\ProductSearchInterface` | Replace the search backend (alias the interface) |

Listeners of domain events must not flush the entity manager; dispatch a Messenger message for
follow-up work (see ADR 0004). More events are added with every phase and listed here.
