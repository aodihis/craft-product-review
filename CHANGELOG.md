# Release Notes for Product Review

## Unreleased

- Added a `ratingAlgorithm` setting, choosing between the plain `average` and a `bayesian` average that weights a product’s rating by how many reviews it has. It defaults to `average`, which is the existing behaviour.
- Added a `bayesianPriorWeight` setting, controlling how many reviews a product needs before its own rating outweighs the catalogue average. It defaults to `10`.
- Improved product query performance by indexing the columns the average-rating aggregate reads, which measured about four times faster on a catalogue of 20,000 products and 400,000 reviews.
- Fixed `averageRating` being empty rather than `0` for products with no reviews, which sorted them first on PostgreSQL.
- Stopped tracking `composer.lock`, which Composer ignores when a site installs the plugin.
- Added contributor documentation recording engineering decisions, product decisions and codebase rules.
- Added Mago formatting and linting, a pre-commit hook, and unit and integration tests for contributors.
- Fixed two broken documentation links in the README.
- Cleaned up the code to pass linting without a baseline.

## 5.2.0 - 2026-08-30

- Added a `maxCharactersPerReview` setting, capping how long a review comment can be. It defaults to `0`, which is no limit, and the count is taken on what the customer typed rather than on the sanitized result.
- Removed `review.plainComment`, which duplicated what `|striptags` already does. Use `review.renderComment()` to print a comment.
- Added review panels that can be added to product, order and user field layouts.
- Removed the reviewer and product search endpoints, which the rebuilt filters no longer use.
- Rebuilt the reviews list filters using Craft’s own element selectors, so they match the rest of the control panel.
- Added an icon for the Product Review section in the control panel navigation.
- Fixed a duplicate variant being recorded when an order contained the same variant on more than one line item.
- Fixed the control panel showing two stars for a review with no rating.
- Removed the unused review table asset bundle and Twig variable class, neither of which was ever registered.

## 5.1.0 - 2026-08-25

> [!IMPORTANT]
> Add the “View product reviews” permission to any user group that needs access to the Product
> Review section.

- Fixed a potential XSS issue when rendering review comments in the control panel.
- Review comments are now sanitized when saved, in addition to when they are rendered.
- Added full documentation under `docs/`, linked from the readme.
- Added `review.renderComment()`, which renders a comment as sanitized HTML without needing `|raw`.
- Fixed a review staying editable after it had already been submitted.
- The control panel reviews table now shows comments as plain text instead of their stored markup.
- Added `review.plainComment` (`getPlainComment()`) for rendering a comment outside HTML, such as in an export or email.
- Fixed review updates not being restricted to the customer who owns the review.
- Fixed the review window being applied backwards, which expired new reviews and reopened old ones.
- Reviews past their review window now fail validation with a message instead of returning an error page.
- Fixed review queries relying on MySQL-only SQL, which prevented the plugin working on PostgreSQL.
- Fixed an unrecognised review status causing a database error instead of a clear one, and added support for querying `expired` reviews.
- Fixed un-submitted reviews appearing in a product's review list and ratings breakdown.
- Fixed the control panel showing a blank author for reviews left by guest customers.
- Fixed the plugin’s translations never loading, as the translation file did not match the `product-review` category.
- Fixed the control panel’s reviewer and product filters returning unfiltered results, and mishandling search terms containing spaces or `&`.
- Fixed the control panel erroring on reviews whose reviewer or product has been deleted.
- Added a “View product reviews” permission, now required for the control panel section and its search endpoints.

## 5.0.0 - 2024-06-27

- Initial release
