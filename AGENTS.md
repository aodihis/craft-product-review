# AGENTS.md

## Before changing code

Read the rules for the area you are touching:

| Area | Rules |
| --- | --- |
| Structure, public API | [architecture](docs/rules/architecture.md) |
| PHP, data, migrations | [backend](docs/rules/backend.md) |
| Control panel templates | [frontend](docs/rules/frontend.md) |
| Dependencies, tooling | [packages](docs/rules/packages.md) |
| Testing | [testing](docs/rules/testing.md) |
| Manual, records, changelog | [documentation](docs/rules/documentation.md) |

Check [engineering](docs/decision/README.md) and [product](docs/product/README.md) decisions before
changing how something works. Do not reverse an accepted one unless asked.

## Keep it simple

Write the simplest code that solves the problem.

- Change only what the task needs. No unrequested features or refactoring.
- Use what Craft, Commerce and Yii provide before writing your own or adding a package.
- Add no abstraction, setting or parameter until something needs it today.
- Do not handle cases that cannot happen.
- Prefer clear names and short functions to comments.
- Delete unused code, unless it is public API.
- If a fix grows large or indirect, stop and say so.

## Never

- Trust a review comment. Sanitize it on save and again on every output.
- Remove or rename public API without deprecating it first.
- Edit a released migration.
- Commit `composer.lock`.
- Regenerate `lint-baseline.toml` or baseline a PHPStan finding to hide a new issue.
- Publish to the public GitBook without asking.

## Before handing over

- `composer check` passes.
- Schema and behaviour changes are tested as in [testing](docs/rules/testing.md).
- `CHANGELOG.md` has one single-line entry for the change.

## Docs

| Folder | Answers | Update when |
| --- | --- | --- |
| `docs/get-started/`, `docs/reviews/` | How do I use this on my site? | What a site can do changes |
| `docs/rules/` | What must I follow? | A constraint or workflow changes |
| `docs/decision/` | Why is it built this way? | You make an engineering choice |
| `docs/product/` | Why does it behave this way? | You make a behaviour choice |

Update docs in the same commit as the code. Rewrite what became wrong, do not only append. State
each fact once and link to it.
