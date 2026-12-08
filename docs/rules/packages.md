# Package rules

- Runtime requirements are PHP, `craftcms/cms` and `craftcms/commerce`. Think hard before adding another, since every site inherits it. Prefer what Craft already ships, such as HTML Purifier.
- Do not require a prerelease version.
- Do not commit `composer.lock` ([0009](../decision/0009-do-not-commit-composer-lock.md)).
- Mark files a site does not need as `export-ignore` in `.gitattributes`.

## Quality tools

```bash
composer phpstan    # level 5, must stay clean
composer check-cs
composer fix-cs     # check the diff first on Windows, line endings can rewrite every file
```
