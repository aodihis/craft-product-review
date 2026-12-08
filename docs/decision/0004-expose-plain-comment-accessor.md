# 0004. Expose `review.plainComment`

- **Status:** Superseded by [0005](0005-render-comment-is-the-only-comment-accessor.md)
- **Date:** 2026-08-25

## Context

Comments are stored as sanitized HTML. Plain text contexts, such as email or CSV, need the tags removed and the entities decoded.

## Decision

Add `review.plainComment`, returning stripped and decoded text.

## Affects

- `src/models/Review.php`
- Site templates that printed a comment as plain text

## Consequences

The value was decoded text, so pairing it with `|raw` would have been unsafe.
