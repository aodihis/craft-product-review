# Engineering decisions

Why the plugin is built the way it is. Decisions about how it behaves for stores and customers are in [product decisions](../product/README.md).

| No. | Decision | Status |
| --- | --- | --- |
| [0001](0001-reviews-are-records-not-elements.md) | Reviews are records, not Craft elements | Accepted |
| [0002](0002-derive-review-status.md) | Derive review status instead of storing it | Accepted |
| [0003](0003-sanitize-comments-on-save-and-output.md) | Sanitize comments on save and on output | Accepted |
| [0004](0004-expose-plain-comment-accessor.md) | Expose `review.plainComment` | Superseded by 0005 |
| [0005](0005-render-comment-is-the-only-comment-accessor.md) | `renderComment()` is the only comment accessor | Accepted |
| [0006](0006-portable-sql.md) | Write database-portable queries | Accepted |
| [0007](0007-review-panels-are-ui-elements.md) | Review panels are field layout UI elements | Accepted |
| [0008](0008-index-and-cache-for-average-rating.md) | Index and cache the average rating | Accepted |
| [0009](0009-do-not-commit-composer-lock.md) | Do not commit `composer.lock` | Accepted |
| [0010](0010-mago-for-format-and-lint.md) | Use Mago to format and lint | Accepted |
| [0011](0011-no-lint-baseline.md) | Lint with no baseline | Accepted |

## Adding a record

Copy this into `NNNN-short-name.md` with the next number, then add it to the table.

```markdown
# NNNN. Title

- **Status:** Accepted | Rejected | Deprecated | Superseded by NNNN
- **Date:** YYYY-MM-DD

## Context

What problem forced a choice.

## Decision

What was chosen.

## Affects

The files, settings, public APIs and users this touches.

## Consequences

What follows from it, including the costs.
```

Do not rewrite an accepted record to say something different. Add a new one and mark the old one `Superseded by NNNN`. Use `Deprecated` when a decision no longer applies and nothing replaces it, and `Rejected` to record an option that was considered and turned down.
