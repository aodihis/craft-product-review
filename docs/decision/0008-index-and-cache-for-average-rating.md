# 0008. Index and cache the average rating

- **Status:** Accepted
- **Date:** 2026-09-01, amended 2026-12-08 before release

## Context

Every product query joins an average-rating aggregate, whether or not it sorts by rating. The Bayesian algorithm also needs the catalogue-wide average, which as a subquery read the reviews table a second time.

## Decision

- Add a covering index over `productId` and `rating`.
- Cache the catalogue average for an hour, and clear it only when a saved rating changes.
- Keep the old `productId` index, because it backs a foreign key.

## Affects

- `ProductQueryBehavior`, `Reviews::getCatalogueAverageRating()`, `Reviews::invalidateCatalogueAverageRating()`
- `src/migrations/`, schema version 1.0.1
- Performance of every product query on a site

## Consequences

Measured on 20,000 products and 400,000 reviews with MySQL 8: about 340ms to 100ms for the plain average, and 395ms to 110ms for Bayesian. Changes made outside the service, such as cascaded deletes, can take up to an hour to reach the average.
