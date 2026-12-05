# 0001 – Modular monolith, entities per module

Date: 2026-12-05 · Status: accepted

## Context
The prompt requires bounded-context modules under `src/` that only talk through public services and domain events.

## Decision
- Each module has `Domain/` (entities, value objects, events), `Application/` (services, queries, DTOs),
  `Infrastructure/` (Doctrine listeners, repositories, adapters) and `UI/` (storefront controllers,
  admin CRUD, forms, Twig components). Empty layers are not created.
- Doctrine maps one attribute mapping per module (`config/packages/doctrine.yaml`).
- **Cross-module associations** are allowed only as unidirectional references to another module's
  aggregate root (e.g. `Product → TaxClass`, `Price → ProductVariant`). A module never uses another
  module's repositories or entity internals; it calls that module's application services
  (`PriceQuery`, `PriceManager`, `StockQuery`, `StockManager`, `ShopSettingsProvider`, …).
- Read models for listing pages (`ProductListingQuery`, `FilterFacetQuery`) may join tables of other
  modules in SQL for performance (no N+1). Writes never cross module boundaries.

## Consequences
Clear ownership and testable services, at the price of some duplication in read models.
