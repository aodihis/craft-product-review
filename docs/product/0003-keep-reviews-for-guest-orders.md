# 0003. Keep reviews for guest orders

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

When a guest later registers with the same email, Craft claims the existing inactive account rather than creating a new one.

## Decision

Create reviews for guest orders as for any other. Only an order with no customer at all is skipped.

## Affects

- `Reviews::createReviewForOrder()`
- The control panel, which shows the email as the reviewer's name for guests

## Consequences

Past reviews become the customer's when they register. Until then they sit pending, and can expire first.
