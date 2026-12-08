# 0002. Do not create reviews for guest orders

- **Status:** Rejected, see [0003](0003-keep-reviews-for-guest-orders.md)
- **Date:** 2026-08-25

## Context

Commerce attaches an inactive customer account to a guest order. That account cannot sign in, so its reviews cannot be submitted yet.

## Decision

Proposed: skip orders whose customer has no credentials. This was implemented and then reverted the same day.

## Affects

- `Reviews::createReviewForOrder()`
- Guest customers who register later

## Consequences

It would have denied reviews to customers who register later with the same email.
