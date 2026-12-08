# 0011. Lint with no baseline

- **Status:** Accepted
- **Date:** 2026-12-09

## Context

[0010](0010-mago-for-format-and-lint.md) kept the issues that predated the linter in `lint-baseline.toml`. A baseline hides debt, and nobody is prompted to clear it.

## Decision

- Fix the existing issues and delete the baseline. This replaces only the baseline point of 0010.
- Turn off `too-many-methods`, `too-many-properties`, `cyclomatic-complexity` and `kan-defect`. Meeting them means splitting classes that sites call.
- Turn off `no-shorthand-ternary`. `?:` is shorter and idiomatic in Craft.
- Suppress a rule in place with `@mago-expect` where the code must stay as it is, such as public static properties and migration class names.

## Affects

- `mago.toml`, `lint-baseline.toml` (removed), most files in `src/`
- Contributors. No behaviour or public API changes

## Consequences

Every lint issue now fails the commit. Class size is left to review.
