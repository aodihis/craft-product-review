# Documentation rules

## The manual

`docs/get-started/` and `docs/reviews/` are for developers using the plugin on their site.

- Settings go in `get-started/configuration.md`, control panel screens in `reviews/control-panel.md`.
- Methods go by who can call them:

| Callable on | Page |
| --- | --- |
| Products and users | `reviews/available-custom-behavior.md` |
| Reviews | `reviews/review.md` |
| Twig only | `reviews/available-functions.md` |
| PHP only | `reviews/services.md` |

- List a new page in `docs/SUMMARY.md`.
- Write in second person, present tense, imperative, with one H1 per page, in the style of the [Verbb plugin docs](https://verbb.io/craft-plugins/wishlist/docs/get-started/installation-setup).
- Verify every example against the code.
- Never document unreleased behaviour, databases or SQL, internal classes, or Craft's own APIs.
- The manual is published publicly on GitBook. Ask before publishing.

## Rules and decision records

- Keep `docs/rules/`, `docs/decision/` and `docs/product/` out of `docs/SUMMARY.md`.
- Use the template and statuses in [engineering decisions](../decision/README.md#adding-a-record).

## Changelog

- One short, single-line sentence per change, under the topmost heading. Detail belongs in the commit message.
- Unreleased work goes under `## Unreleased`, which Craft ignores. At release, rename it to `## X.Y.Z - YYYY-MM-DD`, or Craft hides the whole release.
- If a site owner must act after updating, also add a one-sentence `> [!IMPORTANT]` note under the version heading saying what to do.
