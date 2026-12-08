# 0002. Derive review status instead of storing it

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

A review is `pending`, `live` or `expired`. Expiry depends on the current time and on the `maxDaysToReview` setting, so a stored status would go stale.

## Decision

Status is worked out from `updateCount`, `dateCreated` and `maxDaysToReview`. `updateCount` of 0 means not yet submitted. The model and the query must apply the same rule.

An unrecognised status passed to a query throws `InvalidArgumentException`. `null` means no filter.

## Affects

- `Review::getStatus()`, `Review::getIsPastReviewWindow()`
- The status condition in `src/services/Reviews.php`
- The `status` criterion of the service and `craft.productReview`
- Control panel panels and any site template that filters by status

## Consequences

Changing `maxDaysToReview` changes the status of existing reviews immediately. A change to the rule has to be made in both the model and the query.
