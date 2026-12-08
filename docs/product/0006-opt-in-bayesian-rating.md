# 0006. Bayesian rating is opt-in

- **Status:** Accepted
- **Date:** 2026-09-01

## Context

With a plain mean, a product with one 5-star review outranks one with 200 reviews averaging 4.8.

## Decision

- Add `ratingAlgorithm`, defaulting to the plain mean, and `bayesianPriorWeight`, defaulting to 10.
- Treat an unset or unrecognised value as the plain mean.
- Score a product with no submitted ratings as 0, not the catalogue average.

## Affects

- Settings `ratingAlgorithm` and `bayesianPriorWeight`
- `product.averageRating`, wherever it is printed or sorted on
- Sites that opt in. Others see no change.

## Consequences

Under `bayesian` the adjusted number is what customers see. A single 5-star review shows as less than 5.
