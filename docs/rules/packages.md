# Package rules

- Runtime requirements are PHP, `craftcms/cms` and `craftcms/commerce`. Think hard before adding another, since every site inherits it. Prefer what Craft already ships, such as HTML Purifier.
- Do not require a prerelease version.
- Do not commit `composer.lock` ([0009](../decision/0009-do-not-commit-composer-lock.md)).
- Mark files a site does not need as `export-ignore` in `.gitattributes`.

## Quality tools

```bash
composer fmt        # format with Mago
composer lint       # lint with Mago and the project rules
composer phpstan    # level 5, must stay clean
composer check      # everything, including tests
```

The pre-commit hook formats staged PHP files and lints the project ([0010](../decision/0010-mago-for-format-and-lint.md)).

## Project lint rules

| Rule | Rejects |
| --- | --- |
| `no-inline-comments` | Comments on individual lines. Tool directives are allowed |
| `max-docblock-words` | Descriptions over 50 words, or 15 on interfaces and enums |
| `no-variable-comments` | Prose docblocks on variables, properties and constants |
| `no-implicit-state` | `global`, static locals and static properties |
| `no-array-filter-map` | `array_map` and `array_filter` applied directly to each other |
| `no-chained-casts` | A cast of a cast |
| `no-conditional-empty-array-spread` | Spreading a ternary with an empty array branch |

Blank lines before `return` and after control blocks are applied by the formatter.
