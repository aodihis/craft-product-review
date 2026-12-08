# Backend rules

## PHP and Craft

- PHP 8.2 or later, Craft CMS 5, Craft Commerce 5.
- Register services in `src/plugin/Services.php`.
- Put validation in `defineRules()`, never `rules()`.
- Add every attribute filled from a database row to the model's `safe` rule.
- Use the `product-review` translation category, and pass values as parameters, never inside the key.

## Data access

- Read through `craft\db\Query`, not Active Record.
- Write portable SQL for MySQL and PostgreSQL ([0006](../decision/0006-portable-sql.md)).
- End a paged sort on a unique column, or rows can repeat or go missing between pages.
- Every purchase creates an empty review. Filter to `live` for anything public.

## Schema changes

1. Change `src/migrations/Install.php` for new installs.
2. Add a migration for existing installs.
3. Raise `$schemaVersion` in `src/Plugin.php`.
4. Test both an upgrade and a fresh install.

## Security

- In the public save action, throw on a failed ownership or edit limit check. Do not add an error to the model, because `validate()` clears it.
- Require the view permission in `ReviewCpController::beforeAction()`.
- Never let the client supply query criteria.
- Sanitize comments on save and again on output ([0003](../decision/0003-sanitize-comments-on-save-and-output.md)).
