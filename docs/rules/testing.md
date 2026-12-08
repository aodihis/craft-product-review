# Testing rules

Run `composer check` first.

## Local site

Use a Craft 5 site with Commerce 5, and require your checkout as a Composer path repository so edits apply without reinstalling:

```json
"repositories": [
    { "type": "path", "path": "../product-review" }
]
```

```bash
composer require aodihis/product-review:@dev
php craft plugin/install product-review
```

- In a container, `path` is the path inside the container, so mount the checkout there. A Unix-style shell on Windows can mangle container paths.
- Choose an order status in the plugin settings, or no reviews are created.
- `composer install` enables the pre-commit hook unless you already set a hooks path. `composer hooks` does the same.

| Tests | Run with | Needs |
| --- | --- | --- |
| Unit, in `tests/unit/` | `composer test` | Nothing else |
| Integration, `tests/integration/run.php` | `php path/to/product-review/tests/integration/run.php` from the site root | A `dev` site with Craft 5, Commerce 5 and the plugin installed. It rolls back what it creates |
| Lint rules, in `tooling/mago/tests/` | `composer lint:test` | Nothing else |

The integration test does not cover HTTP requests or control panel screens. Check those by hand.

## What to cover

1. An order reaching the review status creates one review per product, and repeating it adds none.
2. The owner can submit once. Guests, other users, bad ratings and expired reviews are refused.
3. `averageRating` is right and sorts correctly under both algorithms, with unrated products at 0.
4. The control panel list, detail page, panels and settings screen load and save.

## Schema changes

Test two paths:

- **Upgrade:** install the previous version, create reviews, switch to the new code, run `php craft up`, and check the data is intact.
- **Fresh install:** uninstall the plugin and install it again.

## Pitfalls

- Craft Solo allows one user. Use Pro to test with customers.
- A console script must call `Craft::$app->getProjectConfig()->saveModifiedConfigData()`, or web requests will not see its settings.
- After swapping the plugin's code on a running site, restart PHP, or it may keep running the old classes.
- A fresh install rewrites `config/project/`. Back it up first if the site matters.
