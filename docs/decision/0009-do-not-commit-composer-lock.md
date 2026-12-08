# 0009. Do not commit `composer.lock`

- **Status:** Accepted
- **Date:** 2026-12-08

## Context

Composer ignores a plugin's lock file when a site installs it. A stale one raised Dependabot alerts for packages pulled in by Craft CMS.

## Decision

Do not track `composer.lock`, and ignore it.

## Affects

- `.gitignore`, local development
- Not affected: sites, which resolve versions from their own lock file

## Consequences

Contributors resolve current versions, so two checkouts can differ.
