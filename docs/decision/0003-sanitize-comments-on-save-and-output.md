# 0003. Sanitize comments on save and on output

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

Comments are written by customers and shown in the control panel, in site templates the plugin does not control, and in JSON responses.

## Decision

`saveReview()` runs the comment through HTML Purifier, with the same configuration as Twig's `|purify`. Every render site escapes or purifies again.

Existing rows were not migrated.

## Affects

- `Reviews::saveReview()`, `Reviews::sanitizeComment()`, `Review::renderComment()`
- `src/templates/_view.twig`, `src/templates/index.twig`, the review panel templates
- Site templates and JSON consumers

## Consequences

Output escaping stays necessary, because older rows are raw and the right escaping depends on where the text goes. Comments are stored as HTML, so a typed `&` is saved as `&amp;`.
