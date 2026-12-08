# Architecture rules

## Layout

| Path | Holds |
| --- | --- |
| `src/Plugin.php` | Event, route, permission and behavior registration |
| `src/services/` | `Reviews` for all review logic, `FrontEnd` for `craft.productReview` |
| `src/controllers/` | `ReviewController` for the public write, `ReviewCpController` for the control panel |
| `src/behaviors/` | Methods added to products, users and product queries |
| `src/models/`, `src/records/` | Review and settings models, Active Records |
| `src/fieldlayoutelements/` | Read-only review panels |

## Constraints

- Reviews are not Craft elements ([0001](../decision/0001-reviews-are-records-not-elements.md)).
- Status is derived, never stored ([0002](../decision/0002-derive-review-status.md)).
- Put review logic in the Reviews service. Controllers check the request and call it.
- `ProductQueryBehavior` runs on **every** product query on a site. Keep it cheap, and measure any change to it.
- Record a decision that changes any of the above in `docs/decision/`.

## Public API

Public API is anything a site can call or store: `Reviews` service methods, model accessors, behavior methods, `craft.productReview`, and setting names.

To retire one:

1. Keep it working by forwarding to the replacement, with the same behaviour.
2. Add `@deprecated in X.Y.0. Use [[replacement()]] instead.` to its docblock.
3. Log it with `Craft::$app->getDeprecator()->log(__METHOD__, '...')`.
4. Name the old and new API in the changelog.
5. Delete it only in the next major version.

This does not apply to something that has never appeared under a released heading in `CHANGELOG.md`.
