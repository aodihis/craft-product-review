# 0001. An order status creates the review slots

- **Status:** Accepted
- **Date:** 2026-08-25 (recorded; the choice predates this log)

## Context

Only customers who bought a product should be asked to review it, and stores differ in when an order counts as fulfilled.

## Decision

When an order reaches the status chosen in the settings, create one empty review per product on the order. Variants of one product bought together share a review. The customer has `maxDaysToReview` days to fill it in, and 0 means no limit.

## Affects

- Settings `orderStatusToReview` and `maxDaysToReview`
- `Plugin::registerOnOrderStatusChange()`, `Reviews::createReviewForOrder()`
- Customers, who can only review what they ordered

## Consequences

Nothing happens until a status is chosen. The window runs from when the review is created, not from when the customer first sees it.
