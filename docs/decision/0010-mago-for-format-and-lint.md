# 0010. Use Mago to format and lint

- **Status:** Accepted
- **Date:** 2026-12-09
- **Amended by:** [0011](0011-no-lint-baseline.md), which replaces the baseline point

## Context

ECS formatted the code, but the project also wanted custom lint rules, ported from the rules used in another of the author's projects.

## Decision

- Replace ECS with Mago for formatting and linting, and keep PHPStan for analysis.
- Write the custom rules as a Mago extension in `tooling/mago/`.
- Keep the existing lint issues in `lint-baseline.toml`, so only new ones fail.
- Leave Mago's `strict-types` rule off, because adding the declaration changes runtime behaviour.

## Affects

- `mago.toml`, `lint-baseline.toml`, `tooling/mago/`, `.githooks/`, `composer.json`
- Every PHP file, which was reformatted once
- Contributors. Sites are not affected, since none of this ships in the package

## Consequences

PHPStan is now a direct development requirement, limited to one process because its parallel mode hung on PHP 8.5. The extension API is new, so a Mago upgrade needs `composer lint:test`.
