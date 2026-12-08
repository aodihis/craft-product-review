# 0005. Viewing reviews needs a permission

- **Status:** Accepted
- **Date:** 2026-08-25

## Context

Any control panel user could read every review, and the search endpoints returned whole user records.

## Decision

Add a "View product reviews" permission and require it for every action of the control panel controller.

## Affects

- `ReviewCpController::beforeAction()`, the registered permissions, the review panels
- Existing non-admin users, who lost access until the permission was granted

## Consequences

New control panel actions are covered without opting in. The change needed an upgrade note in the release notes.
