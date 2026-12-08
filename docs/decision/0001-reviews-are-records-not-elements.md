# 0001. Reviews are records, not Craft elements

- **Status:** Accepted
- **Date:** 2026-08-25 (recorded; the choice predates this log)

## Context

A review needs storing, querying and showing in the control panel. Craft offers elements for this, as well as plain models with Active Records.

## Decision

Reviews are plain models and Active Records, deliberately not Craft elements. Reads go through `craft\db\Query` in the Reviews service.

## Affects

- `src/models/Review.php`, `src/records/`, `src/services/Reviews.php`, `src/db/Table.php`
- The control panel list, which is built on `VueAdminTable` rather than an element index
- Anything that would expect element features on a review, such as element queries or field layouts

## Consequences

The plugin provides its own querying, listing, filtering and permissions for reviews. The original reasoning was not written down.
