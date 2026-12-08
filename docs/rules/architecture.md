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
- Anything a site can call is public API. Deprecate before removing, as described in `AGENTS.md`.
- Record a decision that changes any of the above in `docs/decision/`.
