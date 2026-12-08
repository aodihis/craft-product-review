# 0007. Review panels are field layout UI elements

- **Status:** Accepted
- **Date:** 2026-08-26

## Context

Reviews should be visible from the product, order or customer they belong to. Customers write them on the front end, so there is nothing to fill in or store on that element.

## Decision

Offer three read-only field layout UI elements, not fields. Each is offered only to its own layout type. The paging endpoint accepts a source key from an allow-list, so the plugin always builds the query criteria.

## Affects

- `src/fieldlayoutelements/`, `Plugin::registerFieldLayoutUiElements()`
- `ReviewCpController`, `src/templates/_fieldlayoutelements/`
- Site owners, who choose whether and where a panel appears

## Consequences

Product panels list submitted reviews only. Order and user panels include every status. Rendering requires the same view permission as the plugin section.
