# 0005. `renderComment()` is the only comment accessor

- **Status:** Accepted
- **Date:** 2026-08-26
- **Supersedes:** [0004](0004-expose-plain-comment-accessor.md)

## Context

`plainComment` existed to reconcile stored HTML with non-HTML contexts, a distinction its two callers did not need.

## Decision

Remove `plainComment`. Print a comment with `review.renderComment()`, which purifies and returns `Twig\Markup`. It is a method, not a property, because purifying has a cost, and the result is memoized per comment.

## Affects

- `src/models/Review.php`, the review panel templates, the control panel table
- Site templates that used `review.plainComment`, which stopped working in 5.2.0

## Consequences

Plain text output uses `review.comment` with Twig's escaping or `|striptags`, and stored entities stay encoded. The removal was listed in the 5.2.0 release notes.
