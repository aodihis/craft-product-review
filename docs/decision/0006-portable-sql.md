# 0006. Write database-portable queries

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

Craft supports MySQL and PostgreSQL. The queries used `GROUP_CONCAT`, `DATE_ADD` and `NOW()`, which are MySQL-specific, and `NOW()` follows the database host's clock while dates are stored in UTC.

## Decision

Avoid dialect-specific SQL instead of branching on the driver. Variant IDs are loaded in a second query, and date cutoffs are computed in PHP and bound as parameters.

## Affects

- `src/services/Reviews.php`, `src/behaviors/ProductQueryBehavior.php`

## Consequences

New queries must follow the same approach, including NULL ordering, which differs between the two databases. PostgreSQL has not been tested against a live instance.
