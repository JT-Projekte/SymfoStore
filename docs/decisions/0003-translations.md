# 0003 – Translations

Date: 2026-12-05 · Status: accepted

- Translatable content uses translation entities (`ProductTranslation`, `CategoryTranslation`,
  `PropertyTranslation`, `PropertyValueTranslation`) built on `AbstractTranslation` +
  `TranslatableTrait`, one row per locale. Lookups fall back to German.
- Slugs are unique per locale. URLs: German at the root, English under `/en`
  (`/{category}/{product}` and `/en/{category}/{product}`). Every product has exactly one
  canonical URL (main category); other category paths and outdated slugs answer with 301.
- Category slugs that collide with static routes (e.g. `konto`, `suche`) are shadowed by those
  routes – the catch-all catalog routes have the lowest priority.
- UI strings use Symfony Translation with ICU message format, catalogues `de` and `en`.
- Manufacturer names and media alt texts are not translated in v1.
