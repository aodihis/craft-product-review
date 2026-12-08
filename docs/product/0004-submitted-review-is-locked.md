# 0004. A submitted review is locked

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

The edit limit was off by one, so a review could be written twice. The limit is not yet a configurable setting.

## Decision

A review locks once it has been submitted. The check is `updateCount > 0`, not whether there is a comment, because the comment is optional.

## Affects

- `Review::getHasReachedEditLimit()`, `ReviewController::actionSave()`
- Customers, who cannot change a review after submitting it

## Consequences

If the limit becomes a setting, `updateCount` must stop counting the first submission in the same change, or the limit will be off by one again.
